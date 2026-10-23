<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\BroadcastDriver;
use App\Http\Controllers\System\RealtimePollController;
use App\Http\Request;
use App\Infrastructure\Services\Markdown\NativeMarkdownConverter;
use App\Notifications\Drivers\NativeSocketSmtpMailer;
use App\Plugins\AiAssistantPlugin\Services\LocalHeuristicAiProvider;
use App\Plugins\EpisodeDiscussionPlugin\ReleaseSources\LocalScheduleReleaseSource;
use App\Realtime\LocalRingBufferBroadcastPublisher;
use App\Security\CaptchaVerifier;
use App\Security\NativeCaptchaProvider;
use App\Security\NativeDomHtmlSanitizer;
use App\Security\Session\DedicatedFileSessionHandler;
use App\Security\ShellGuard;
use PHPUnit\Framework\TestCase;

final class HostingSubsystemIsolationTest extends TestCase
{
    public function testShellGuardAuditsEnvironmentAndEliminatesAppExecCalls(): void
    {
        $audit = ShellGuard::auditEnvironment();
        $this->assertArrayHasKey('shell_execution_allowed', $audit);
        $this->assertArrayHasKey('functions_available', $audit);
        $this->assertFalse(ShellGuard::isShellExecutionAllowed());

        $imageProcessorCode = (string)file_get_contents(\App\Core\Path::app('Storage/ImageProcessor.php'));
        $this->assertStringNotContainsString('@exec(', $imageProcessorCode);
        $this->assertStringNotContainsString('shell_exec(', $imageProcessorCode);

        $releaseCmdCode = (string)file_get_contents(\App\Core\Path::app('Console/Commands/ReleaseBuildCommand.php'));
        $this->assertStringNotContainsString('passthru(', $releaseCmdCode);
    }

    public function testLocalRingBufferBroadcastPublisherAndPollingController(): void
    {
        $this->assertSame(BroadcastDriver::Local, BroadcastDriver::fromConfig('local'));
        $tempFile = sys_get_temp_dir() . '/rt_ring_' . bin2hex(random_bytes(6)) . '.json';

        try {
            $publisher = new LocalRingBufferBroadcastPublisher($tempFile, 10, 120);
            $this->assertTrue($publisher->isEnabled());

            $this->assertTrue($publisher->publish('thread.10', ['event' => 'post.created', 'post_id' => 501]));
            $this->assertTrue($publisher->publish('thread.10', ['event' => 'post.created', 'post_id' => 502]));
            $this->assertTrue($publisher->publish('category.2', ['event' => 'thread.created', 'thread_id' => 11]));

            $threadEvents = $publisher->pollEvents(['thread.10'], 0);
            $this->assertCount(2, $threadEvents);
            $this->assertSame(1, $threadEvents[0]['id']);
            $this->assertSame(2, $threadEvents[1]['id']);

            $sinceFirst = $publisher->pollEvents(['thread.10'], 1);
            $this->assertCount(1, $sinceFirst);
            $this->assertSame(502, $sinceFirst[0]['data']['post_id']);

            $controller = new RealtimePollController($publisher);
            $request = new \App\Http\Psr7Request('GET', '/system/realtime/poll?topics=thread.10&since_id=1');
            $response = $controller->poll($request);
            $this->assertSame(200, $response->getStatusCode());

            $body = json_decode((string)$response->getBody(), true);
            $this->assertSame('ok', $body['status'] ?? null);
            $this->assertSame(2, $body['last_id'] ?? null);
            $this->assertCount(1, $body['events'] ?? []);
        } finally {
            @unlink($tempFile);
        }
    }

    public function testNativeCaptchaProviderChallengeAndReplayProtection(): void
    {
        $nonceFile = sys_get_temp_dir() . '/captcha_nonces_' . bin2hex(random_bytes(6)) . '.json';

        try {
            $provider = new NativeCaptchaProvider('test-native-captcha-secret-key-32b', 300, $nonceFile);
            $challenge = $provider->generateChallenge('203.0.113.5');

            $this->assertArrayHasKey('challenge_token', $challenge);
            $this->assertArrayHasKey('question', $challenge);
            $this->assertStringStartsWith('data:image/svg+xml;base64,', $challenge['svg_data_uri']);

            if (preg_match('/^(\d+)\s*([+-])\s*(\d+)\s*=\s*\?$/', $challenge['question'], $m) !== 1) {
                $this->fail('Unexpected captcha question format: ' . $challenge['question']);
            }

            $answer = $m[2] === '+' ? ((int)$m[1] + (int)$m[3]) : ((int)$m[1] - (int)$m[3]);
            $validSubmission = $challenge['challenge_token'] . ':' . $answer;
            $wrongSubmission = $challenge['challenge_token'] . ':' . ($answer + 99);

            $this->assertFalse($provider->verify($wrongSubmission, '203.0.113.5'));
            $this->assertFalse($provider->verify($validSubmission, '198.51.100.9'));
            $this->assertTrue($provider->verify($validSubmission, '203.0.113.5'));
            $this->assertFalse($provider->verify($validSubmission, '203.0.113.5'));

            $verifier = CaptchaVerifier::createNative('test-native-captcha-secret-key-32b');
            $ch2 = $verifier->generateChallenge();
            $this->assertNotEmpty($ch2['challenge_token']);
        } finally {
            @unlink($nonceFile);
        }
    }

    public function testNativeDomHtmlSanitizerAndNativeMarkdownConverter(): void
    {
        $sanitizer = new NativeDomHtmlSanitizer();
        $dirtyHtml = '<p class="lead" onclick="alert(1)">Hello <strong>World</strong></p>'
            . '<script>evil()</script>'
            . '<a href="javascript:alert(2)" target="_blank">Bad Link</a>'
            . '<a href="https://example.com/safe" title="Safe">Safe Link</a>'
            . '<img src="data:text/html;base64,PHNjcmlwdD4=" alt="bad" />';

        $cleanHtml = $sanitizer->sanitize($dirtyHtml);
        $this->assertStringContainsString('<p class="lead">Hello <strong>World</strong></p>', $cleanHtml);
        $this->assertStringNotContainsString('<script', $cleanHtml);
        $this->assertStringNotContainsString('onclick', $cleanHtml);
        $this->assertStringNotContainsString('javascript:', $cleanHtml);
        $this->assertStringContainsString('href="https://example.com/safe"', $cleanHtml);
        $this->assertStringNotContainsString('data:text/html', $cleanHtml);

        $markdown = new NativeMarkdownConverter(false);
        $mdInput = "# Heading 1\n\nThis is **bold**, *italic*, and `inline code`.\n\n- [x] Done task\n- [ ] Pending task\n\n```php\necho 'hi';\n```";
        $rendered = $markdown->convert($mdInput);

        $this->assertStringContainsString('<h1>Heading 1</h1>', $rendered);
        $this->assertStringContainsString('<strong>bold</strong>', $rendered);
        $this->assertStringContainsString('<em>italic</em>', $rendered);
        $this->assertStringContainsString('<code>inline code</code>', $rendered);
        $this->assertStringContainsString('type="checkbox"', $rendered);
        $this->assertStringContainsString('<pre><code class="language-php">', $rendered);
    }

    public function testDedicatedFileSessionHandlerAndNativeSocketSmtpValidation(): void
    {
        $sessDir = sys_get_temp_dir() . '/isolated_sess_' . bin2hex(random_bytes(6));

        try {
            $handler = new DedicatedFileSessionHandler($sessDir);
            $this->assertTrue($handler->open($sessDir, 'PHPSESSID'));
            $this->assertSame('', $handler->read('session_abc_123'));
            $this->assertTrue($handler->write('session_abc_123', 'user_id|i:42;'));
            $this->assertSame('user_id|i:42;', $handler->read('session_abc_123'));
            $this->assertTrue($handler->destroy('session_abc_123'));
            $this->assertSame('', $handler->read('session_abc_123'));
        } finally {
            @rmdir($sessDir);
        }

        $mailer = new NativeSocketSmtpMailer([
            'host' => 'smtp.example.com',
            'port' => 587,
            'from_address' => 'noreply@example.com',
            'from_name' => 'Forum',
        ]);
        $this->assertTrue($mailer->isEnabled());
    }

    public function testLocalHeuristicAiProviderAndLocalScheduleReleaseSource(): void
    {
        $ai = new LocalHeuristicAiProvider(['max_sentences' => 2]);
        $article = 'Paylaşımlı web hosting ortamlarında harici servisler olmadan çalışabilmek çok önemlidir. '
            . 'SQLite ve dosya tabanlı önbellek sürücüleri sayesinde sıfır yapılandırma ile kurulum yapılabilir. '
            . 'Arka plan görevleri web-cron ve fırsatçı görev çalıştırıcı ile sorunsuz yürütülür. '
            . 'Bu mimari tüm forum özelliklerinin her sunucuda çalışmasını garanti eder.';

        $summary = $ai->summarize($article);
        $this->assertNotEmpty($summary);
        $this->assertLessThan(strlen($article), strlen($summary));

        $tags = $ai->suggestTags($article, [
            ['name' => 'Hosting', 'slug' => 'hosting'],
            ['name' => 'SQLite', 'slug' => 'sqlite'],
            ['name' => 'Basketbol', 'slug' => 'basketbol'],
        ]);
        $this->assertContains('Hosting', $tags);
        $this->assertContains('SQLite', $tags);
        $this->assertNotContains('Basketbol', $tags);

        $scheduleFile = sys_get_temp_dir() . '/local_schedule_' . bin2hex(random_bytes(6)) . '.json';
        file_put_contents($scheduleFile, json_encode([
            'releases' => [
                [
                    'release_id' => 'ep_101',
                    'media_id' => 55,
                    'media_title' => 'Solo Leveling Season 2',
                    'episode_number' => 8,
                    'airing_at' => 1760000000,
                ],
            ],
        ]));

        try {
            $source = new LocalScheduleReleaseSource($scheduleFile);
            $releases = $source->fetchLatestReleases();
            $this->assertCount(1, $releases);
            $this->assertSame('Solo Leveling Season 2', $releases[0]['media_title']);
            $this->assertSame(8.0, $releases[0]['episode_number']);
        } finally {
            @unlink($scheduleFile);
        }
    }
}
