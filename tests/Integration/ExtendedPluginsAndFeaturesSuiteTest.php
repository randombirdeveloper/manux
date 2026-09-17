<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\HybridCacheManager;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Services\BackupManager;
use App\Infrastructure\Services\DiffRenderer;
use App\Plugins\AntiSpamPlugin\Services\AbuseFingerprintDetector;
use App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator;
use App\Plugins\AntiSpamPlugin\Services\RateLimitGuard;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher;
use App\Plugins\OAuthPlugins\DiscordAuthPlugin;
use App\Plugins\OAuthPlugins\FacebookAuthPlugin;
use App\Plugins\OAuthPlugins\GithubAuthPlugin;
use App\Plugins\OAuthPlugins\GoogleAuthPlugin;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine;
use App\Plugins\TopicDraftPlugin\Controllers\DraftApiController;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\View\ComponentSlotEngine;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

final class ExtendedPluginsAndFeaturesSuiteTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $user1 = new User();
        $user1->username = 'tester_one';
        $user1->email = 'tester1@example.com';
        $user1->password_hash = password_hash('Secret123!', PASSWORD_BCRYPT);
        $user1->reputation = 50;
        $user1->role_id = 2;
        $user1->is_active = true;
        $user1->created_at = date('Y-m-d H:i:s');
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'tester_two';
        $user2->email = 'tester2@example.com';
        $user2->password_hash = password_hash('Secret123!', PASSWORD_BCRYPT);
        $user2->reputation = 5;
        $user2->role_id = 2;
        $user2->is_active = true;
        $user2->created_at = date('Y-m-d H:i:s');
        $this->em->persist($user2);

        $this->em->flush();
    }

    public function testHybridCacheManagerLifecycle(): void
    {
        $cache = new HybridCacheManager();
        $cache->clear();
        $cache->tags(['tag_users'])->set('key1', 'value1', 60);
        $this->assertTrue($cache->has('key1'));
        $this->assertSame('value1', $cache->get('key1'));

        $cache->invalidateTags(['tag_users']);
        $this->assertFalse($cache->has('key1'));
        $this->assertNull($cache->get('key1'));

        $called = false;
        $result = $cache->remember('key2', 60, function () use (&$called) {
            $called = true;
            return 'computed_val';
        });
        $this->assertTrue($called);
        $this->assertSame('computed_val', $result);

        $calledSecond = false;
        $resultCached = $cache->remember('key2', 60, function () use (&$calledSecond) {
            $calledSecond = true;
            return 'not_called';
        });
        $this->assertFalse($calledSecond);
        $this->assertSame('computed_val', $resultCached);
    }

    public function testComponentSlotEngineAndRegistry(): void
    {
        SlotRegistry::clear();
        SlotRegistry::register('test_slot', function ($ctx) {
            return '<div>Hello ' . ($ctx['name'] ?? 'Guest') . '</div>';
        }, 10);

        $output = ComponentSlotEngine::getInstance()->renderSlot('test_slot', ['name' => 'John']);
        $this->assertSame('<div>Hello John</div>', $output);

        $empty = ComponentSlotEngine::getInstance()->renderSlot('non_existent_slot');
        $this->assertSame('', $empty);
    }

    public function testDiffRendererEngine(): void
    {
        $renderer = new DiffRenderer();
        $old = "Line 1\nLine 2";
        $new = "Line 1\nLine Two Modified";

        $lineDiff = $renderer->renderLineDiff($old, $new);
        $this->assertStringContainsString('diff-container', $lineDiff);

        $wordDiff = $renderer->renderWordDiff($old, $new);
        $this->assertStringContainsString('diff-line', $wordDiff);
    }

    public function testThreadPrefixCqrsOperations(): void
    {
        $repo = new EntityManagerThreadPrefixRepository($this->em, $this->connection);

        $createCmd = new CreateThreadPrefixCommand(
            name: 'Announcement',
            bgColor: '#EF4444',
            textColor: '#FFFFFF',
            icon: 'fa-bullhorn',
            cssClass: 'prefix-announcement',
            isActive: true,
            autoLock: false,
            autoPin: true,
            orderNum: 1,
            categoryIds: [1, 2],
            roleIds: [1, 2]
        );

        $createHandler = new CreateThreadPrefixHandler($repo);
        $prefix = $createHandler->handle($createCmd);

        $this->assertNotNull($prefix->id);
        $this->assertSame('Announcement', $prefix->name);
        $this->assertTrue($prefix->auto_pin);

        $updateCmd = new UpdateThreadPrefixCommand(
            id: (int)$prefix->id,
            name: 'Important Announcement',
            bgColor: '#DC2626',
            textColor: '#FFFFFF',
            icon: 'fa-bell',
            cssClass: 'prefix-important',
            isActive: true,
            autoLock: true,
            autoPin: true,
            orderNum: 2,
            categoryIds: [1],
            roleIds: [1]
        );

        $updateHandler = new UpdateThreadPrefixHandler($repo);
        $updatedPrefix = $updateHandler->handle($updateCmd);

        $this->assertSame('Important Announcement', $updatedPrefix->name);
        $this->assertTrue($updatedPrefix->auto_lock);

        $deleteCmd = new DeleteThreadPrefixCommand((int)$prefix->id);
        $deleteHandler = new DeleteThreadPrefixHandler($repo);
        $deleteResult = $deleteHandler->handle($deleteCmd);

        $this->assertTrue($deleteResult);
        $this->assertNull($repo->findById((int)$prefix->id));
    }

    public function testWarningEngineDisciplinaryActions(): void
    {
        $user1 = $this->em->findOneBy(User::class, ['username' => 'tester_one']);
        $user2 = $this->em->findOneBy(User::class, ['username' => 'tester_two']);
        $this->assertInstanceOf(User::class, $user1);
        $this->assertInstanceOf(User::class, $user2);

        $reason = new WarningReason();
        $reason->title = 'Spamming';
        $reason->points = 25;
        $reason->duration_days = 15;
        $reason->created_at = date('Y-m-d H:i:s');
        $this->em->persist($reason);
        $this->em->flush();

        $warningRepo = new \App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningRepository($this->em);
        $reasonRepo = new \App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningReasonRepository($this->em);
        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);
        $engine = new WarningEngine($warningRepo, $reasonRepo, $userRepo);

        $warning = $engine->issueWarning((int)$user2->id, (int)$user1->id, (int)$reason->id, 'Excessive link posting', null, null);
        $this->assertSame(25, $warning->points);
        $this->assertSame((int)$user2->id, $warning->user_id);

        $activePoints = $engine->getUserActivePoints((int)$user2->id);
        $this->assertSame(25, $activePoints);

        $userWarnings = $engine->getUserWarnings((int)$user2->id);
        $this->assertCount(1, $userWarnings);

        $engine->revokeWarning((int)$warning->id, (int)$user1->id, 'Mistaken warning');
        $revokedPoints = $engine->getUserActivePoints((int)$user2->id);
        $this->assertSame(0, $revokedPoints);
    }

    public function testUserBlockManagerOperations(): void
    {
        $user1 = $this->em->findOneBy(User::class, ['username' => 'tester_one']);
        $user2 = $this->em->findOneBy(User::class, ['username' => 'tester_two']);
        $this->assertInstanceOf(User::class, $user1);
        $this->assertInstanceOf(User::class, $user2);

        $blockRepo = new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBlockRepository($this->em);
        $blockManager = new UserBlockManager($blockRepo);

        $blocked = $blockManager->blockUser((int)$user1->id, (int)$user2->id);
        $this->assertTrue($blocked);
        $this->assertTrue($blockManager->isBlocked((int)$user1->id, (int)$user2->id));

        $blockedList = $blockManager->getBlockedUserIds((int)$user1->id);
        $this->assertCount(1, $blockedList);

        $unblocked = $blockManager->unblockUser((int)$user1->id, (int)$user2->id);
        $this->assertTrue($unblocked);
        $this->assertFalse($blockManager->isBlocked((int)$user1->id, (int)$user2->id));
    }

    public function testReputationContentConcealEngine(): void
    {
        $engine = new ConcealEngine();
        $content = 'Public header. [hide rep=20]Secret Content for VIP[/hide] Public footer.';

        $renderedLow = $engine->filterContent($content, 10, 2);
        $this->assertStringNotContainsString('Secret Content for VIP', $renderedLow);
        $this->assertStringContainsString('concealed-locked-card', $renderedLow);

        $renderedHigh = $engine->filterContent($content, 50, 2);
        $this->assertStringContainsString('Secret Content for VIP', $renderedHigh);
        $this->assertStringNotContainsString('concealed-locked-card', $renderedHigh);
    }

    public function testMentionNotificationService(): void
    {
        $user1 = $this->em->findOneBy(User::class, ['username' => 'tester_one']);
        $user2 = $this->em->findOneBy(User::class, ['username' => 'tester_two']);
        $this->assertInstanceOf(User::class, $user1);
        $this->assertInstanceOf(User::class, $user2);

        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);
        $service = new MentionNotificationService($userRepo);
        $text = 'Hey @tester_two check this new feature out!';
        $notified = $service->processMentions($text, (int)$user1->id, 'post', 42);

        $this->assertContains((int)$user2->id, $notified);

        $rendered = $service->renderMentions($text);
        $this->assertStringContainsString("<a href='" . route_path('user.profile', ['username' => 'tester_two', 'id' => (string)$user2->id]) . "'", $rendered);
    }

    public function testTopicDraftPersistence(): void
    {
        $api = new DraftApiController($this->em);
        $_SESSION['user_id'] = 1;

        $saveRequest = (new Psr7Request('POST', '/api/v1/drafts'))->withParsedBody([
            'title' => 'Draft Title',
            'content' => 'Draft Body Content',
            'category_id' => 1,
        ]);

        $saveResp = $api->save($saveRequest);
        $this->assertSame(200, $saveResp->getStatusCode());

        $getRequest = new Psr7Request('GET', '/api/v1/drafts');
        $getResp = $api->get($getRequest);
        $this->assertSame(200, $getResp->getStatusCode());

        $deleteRequest = new Psr7Request('POST', '/api/v1/drafts/discard');
        $delResp = $api->discard($deleteRequest);
        $this->assertSame(200, $delResp->getStatusCode());
    }

    public function testProfileDecorationService(): void
    {
        $user1 = $this->em->findOneBy(User::class, ['username' => 'tester_one']);
        $this->assertInstanceOf(User::class, $user1);

        $frame = new AvatarFrame();
        $frame->name = 'Neon Glow';
        $frame->asset_path = '/assets/frames/neon.png';
        $frame->css_class = 'frame-neon';
        $frame->min_reputation = 20;
        $frame->is_active = true;
        $this->em->persist($frame);
        $this->em->flush();

        $service = new DecorationService(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseProfileDecorationRepository($this->em));

        $availableToLow = $service->getAvailableFrames(10, 2);
        $this->assertEmpty($availableToLow);

        $availableToHigh = $service->getAvailableFrames(50, 2);
        $this->assertCount(1, $availableToHigh);

        $equipSuccess = $service->equipFrame((int)$user1->id, (int)$frame->id);
        $this->assertTrue($equipSuccess);

        $bannerSuccess = $service->setBanner((int)$user1->id, '/assets/banners/cyber.jpg');
        $this->assertTrue($bannerSuccess);
    }

    public function testPageBuilderRenderer(): void
    {
        $renderer = new CustomPageRenderer();
        $page = new CustomPage();
        $page->title = 'Landing Test';
        $page->slug = 'landing-test';
        $page->content_json = (string)json_encode('Rich Community Experience');

        $rendered = $renderer->render($page);
        $this->assertStringContainsString('Landing Test', $rendered);
        $this->assertStringContainsString('Rich Community Experience', $rendered);
    }

    public function testAntiSpamGuardsAndFingerprints(): void
    {
        $rateGuard = new RateLimitGuard();
        $this->assertTrue($rateGuard->checkIp('127.0.0.1', 60));

        $detector = new AbuseFingerprintDetector();
        $score = $detector->calculateAbuseScore('curl/7.68.0', 'Buy cheap crypto now http://spam.com');
        $this->assertGreaterThanOrEqual(20, $score);

        $captchaGen = new Gd2CaptchaGenerator();
        $phrase = $captchaGen->generatePhrase();
        $this->assertNotEmpty($phrase);
        $this->assertTrue($captchaGen->verify($phrase));
    }

    public function testNewsletterDispatcher(): void
    {
        $dispatcher = new NewsletterDispatcher(new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNewsletterRepository($this->em));
        $campaign = $dispatcher->createCampaign(1, 'Weekly Digest', 'Here are top weekly discussions', 'all');

        $this->assertNotNull($campaign->id);
        $this->assertSame('Weekly Digest', $campaign->subject);

        $token = $dispatcher->generateUnsubscribeToken(1, 'tester1@example.com');
        $this->assertNotEmpty($token);
        $this->assertTrue($dispatcher->unsubscribeByToken($token));
    }

    public function testOAuthPluginsInstantiation(): void
    {
        $google = new GoogleAuthPlugin();
        $this->assertSame('oauth_google', $google->getSlug());

        $facebook = new FacebookAuthPlugin();
        $this->assertSame('oauth_facebook', $facebook->getSlug());

        $discord = new DiscordAuthPlugin();
        $this->assertSame('oauth_discord', $discord->getSlug());

        $github = new GithubAuthPlugin();
        $this->assertSame('oauth_github', $github->getSlug());
    }

    public function testBackupManagerService(): void
    {
        $backupManager = new BackupManager(connection: $this->connection);
        $list = $backupManager->listBackups();
        $this->assertIsArray($list);

        $created = $backupManager->createDatabaseBackup(false);
        $this->assertArrayHasKey('filename', $created);
        $this->assertArrayHasKey('size', $created);

        $deleteResult = $backupManager->deleteBackup($created['filename']);
        $this->assertTrue($deleteResult);
    }
}
