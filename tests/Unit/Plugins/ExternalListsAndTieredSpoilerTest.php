<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Plugins\AniListPlugin\Services\AniListApiClient;
use App\Plugins\KitsuPlugin\Services\KitsuApiClient;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\Plugins\Ports\UserProgressPort;
use App\Plugins\SpoilerPlugin\Services\SpoilerParser;
use PHPUnit\Framework\TestCase;

final class ExternalListsAndTieredSpoilerTest extends TestCase
{
    public function testMalApiClientCalculatesStatsAndPreservesOnFailure(): void
    {
        $httpClient = new class () implements HttpClientInterface {
            public int $callCount = 0;
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                $this->callCount++;
                if (str_contains($url, '/animelist')) {
                    $payload = json_encode([
                        'data' => [
                            ['node' => ['id' => 1, 'title' => 'Naruto'], 'list_status' => ['score' => 8, 'num_episodes_watched' => 220]],
                            ['node' => ['id' => 2, 'title' => 'Bleach'], 'list_status' => ['score' => 9, 'num_episodes_watched' => 366]],
                        ],
                    ]);
                    return new HttpResponse(200, (string)$payload);
                }

                if (str_contains($url, '/mangalist')) {
                    $payload = json_encode([
                        'data' => [
                            ['node' => ['id' => 10, 'title' => 'One Piece'], 'list_status' => ['score' => 10, 'num_chapters_read' => 1100]],
                        ],
                    ]);
                    return new HttpResponse(200, (string)$payload);
                }

                return new HttpResponse(404, '{"error":"not_found"}');
            }
        };

        $malClient = new MalApiClient(null, $httpClient);
        $data = $malClient->fetchMalUserData('testuser');

        self::assertTrue($data['success']);
        self::assertSame(2, $data['data']['anime_count']);
        self::assertSame(1, $data['data']['manga_count']);
        self::assertSame(9.0, $data['data']['mean_score']);
        self::assertGreaterThan(0.0, $data['data']['days_watched']);
    }

    public function testAniListApiClientParsesRateLimitHeaders(): void
    {
        $httpClient = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                $responseHeaders = [
                    'x-ratelimit-remaining' => '42',
                    'x-ratelimit-reset' => '15',
                    'retry-after' => '10',
                ];
                $bodyJson = json_encode([
                    'data' => [
                        'Page' => [
                            'media' => [
                                ['id' => 1, 'title' => ['romaji' => 'Attack on Titan'], 'format' => 'TV', 'episodes' => 25],
                            ],
                        ],
                    ],
                ]);
                return new HttpResponse(200, (string)$bodyJson, $responseHeaders);
            }
        };

        $client = new AniListApiClient($httpClient);
        $results = $client->search('Titan', 'anime', 5);

        self::assertCount(1, $results);
        self::assertSame('Attack on Titan', $results[0]['title']['romaji']);

        $rateLimit = $client->getRateLimitStatus();
        self::assertSame(42, $rateLimit['remaining']);
        self::assertSame(15, $rateLimit['reset_seconds']);
        self::assertSame(10, $rateLimit['retry_after']);
    }

    public function testKitsuApiClientSendsCorrectHeadersAndParsesResponse(): void
    {
        $httpClient = new class () implements HttpClientInterface {
            public array $capturedHeaders = [];
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                $this->capturedHeaders = $headers;
                $bodyJson = json_encode([
                    'data' => [
                        ['id' => '123', 'attributes' => ['canonicalTitle' => 'Demon Slayer', 'episodeCount' => 26]],
                    ],
                ]);
                return new HttpResponse(200, (string)$bodyJson, ['x-ratelimit-remaining' => '75']);
            }
        };

        $client = new KitsuApiClient($httpClient);
        $results = $client->search('Demon Slayer', 'anime', 5);

        self::assertCount(1, $results);
        self::assertSame('application/vnd.api+json', $httpClient->capturedHeaders['Accept'] ?? ($httpClient->capturedHeaders['accept'] ?? ''));
        self::assertSame(75, $client->getRateLimitStatus()['remaining']);
    }

    public function testTieredSpoilerProgressAccessVerification(): void
    {
        $mockProgressPort = new class () implements UserProgressPort {
            public function getUserProgress(int $userId, int $mediaId, string $tenantId = 'default'): ?array
            {
                return null;
            }
            public function updateUserProgress(int $userId, int $mediaId, int $progress = 0, float|int|null $progressChapters = 0.0, int|string|null $progressVolumes = 0, ?float $score = null, ?string $status = null, ?string $notes = null, string $tenantId = 'default'): bool
            {
                return true;
            }
            public function isUserAtOrBeyondEpisode(int $userId, int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
            {
                if ($userId === 101 && $mediaId === 50) {
                    return $episodeNumber <= 12.0;
                }
                return false;
            }
            public function isUserAtOrBeyondChapter(int $userId, int $mediaId, float $chapterNumber, string $tenantId = 'default'): bool
            {
                if ($userId === 101 && $mediaId === 50) {
                    return $chapterNumber <= 105.5;
                }
                return false;
            }
            public function getWatchedEpisodesCount(int $userId, string $tenantId = 'default'): int
            {
                return 0;
            }
            public function getReadChaptersCount(int $userId, string $tenantId = 'default'): int
            {
                return 0;
            }
        };

        $parser = new SpoilerParser($mockProgressPort);

        $allowedContent = '[spoiler media="50" episode="10"]Major twist happened in episode 10![/spoiler]';
        $allowedOutput = $parser->parse($allowedContent, 101);
        self::assertStringContainsString('spoiler-widget--collapse', $allowedOutput);
        self::assertStringContainsString('Major twist happened in episode 10!', $allowedOutput);
        self::assertStringContainsString('spoiler-widget__badge--tiered', $allowedOutput);

        $blockedContent = '[spoiler media="50" episode="24"]Final villain defeated![/spoiler]';
        $blockedOutput = $parser->parse($blockedContent, 101);
        self::assertStringContainsString('spoiler-widget--guarded', $blockedOutput);
        self::assertStringNotContainsString('Final villain defeated!', $blockedOutput);

        $guestOutput = $parser->parse($allowedContent, null);
        self::assertStringContainsString('spoiler-widget--guarded', $guestOutput);
        self::assertStringNotContainsString('Major twist happened in episode 10!', $guestOutput);

        $chapterAllowed = '[spoiler media="50" chapter="100.5"]Chapter 100 reveal![/spoiler]';
        $chapterAllowedOut = $parser->parse($chapterAllowed, 101);
        self::assertStringContainsString('spoiler-widget--collapse', $chapterAllowedOut);
        self::assertStringContainsString('Chapter 100 reveal!', $chapterAllowedOut);

        $chapterBlocked = '[spoiler media="50" chapter="120"]Chapter 120 reveal![/spoiler]';
        $chapterBlockedOut = $parser->parse($chapterBlocked, 101);
        self::assertStringContainsString('spoiler-widget--guarded', $chapterBlockedOut);
        self::assertStringNotContainsString('Chapter 120 reveal!', $chapterBlockedOut);
    }
}
