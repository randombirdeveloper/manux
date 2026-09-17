<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\HybridCacheManager;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Services\BackupManager;
use App\Infrastructure\Services\DiffRenderer;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBlockRepository;
use App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningReasonRepository;
use App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningRepository;
use App\Notifications\NotificationManager;
use App\Plugins\AntiSpamPlugin\Services\AbuseFingerprintDetector;
use App\Plugins\AntiSpamPlugin\Services\Gd2CaptchaGenerator;
use App\Plugins\AntiSpamPlugin\Services\RateLimitGuard;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use App\Plugins\PluginManager;
use App\Plugins\ProfileDecorationPlugin\Components\AvatarFrameComponent;
use App\Plugins\ProfileDecorationPlugin\Components\ProfileBannerComponent;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\Plugins\WebPushPlugin\WebPushPlugin;
use App\View\SlotRegistry;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class PlanExhaustiveAuditPartTwoTest extends TestCase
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
        $user1->username = 'anime_fan';
        $user1->email = 'anime@example.com';
        $user1->password_hash = password_hash('Pass123!', PASSWORD_BCRYPT);
        $user1->reputation = 75;
        $user1->role_id = 2;
        $user1->is_active = true;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'novice_user';
        $user2->email = 'novice@example.com';
        $user2->password_hash = password_hash('Pass123!', PASSWORD_BCRYPT);
        $user2->reputation = 10;
        $user2->role_id = 2;
        $user2->is_active = true;
        $this->em->persist($user2);

        $this->em->flush();
    }

    protected function tearDown(): void
    {
        ThemeHookEngine::getInstance()->clear();
        SlotRegistry::clear();
    }

    public function testItem10ProfileDecorationAndUserDecorations(): void
    {
        $frame = new AvatarFrame();
        $frame->name = 'Golden Sakura Frame';
        $frame->asset_path = '/assets/frames/golden_sakura.png';
        $frame->css_class = 'frame-golden-sakura';
        $frame->min_reputation = 50;
        $frame->is_active = true;

        $this->em->persist($frame);
        $this->em->flush();

        $persistedFrame = $this->em->findOneBy(AvatarFrame::class, ['name' => 'Golden Sakura Frame']);
        $this->assertInstanceOf(AvatarFrame::class, $persistedFrame);

        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $decorationService = new DecorationService(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseProfileDecorationRepository($this->em));
        $equipped = $decorationService->equipFrame((int)$user->id, (int)$persistedFrame->id);
        $this->assertTrue($equipped);

        $bannerSet = $decorationService->setBanner((int)$user->id, 'https://cdn.example.com/banners/cyberpunk.jpg');
        $this->assertTrue($bannerSet);

        $updatedUser = $this->em->find(User::class, $user->id);
        $this->assertSame((int)$persistedFrame->id, $updatedUser->avatar_frame_id);
        $this->assertSame('https://cdn.example.com/banners/cyberpunk.jpg', $updatedUser->banner_url);

        $avatarComp = new AvatarFrameComponent($decorationService);
        $avatarHtml = $avatarComp->render(['frame_id' => (int)$persistedFrame->id, 'avatar_url' => '/avatar.png']);
        $this->assertStringContainsString('golden_sakura.png', $avatarHtml);
        $this->assertStringContainsString("alt='Frame'", $avatarHtml);

        $bannerComp = new ProfileBannerComponent();
        $bannerHtml = $bannerComp->render(['banner_url' => (string)$updatedUser->banner_url, 'username' => $user->username]);
        $this->assertStringContainsString('cyberpunk.jpg', $bannerHtml);
    }

    public function testItem11WarningSystemDisciplineAndAutoBan(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'novice_user']);
        $this->assertInstanceOf(User::class, $user);

        $reason = new WarningReason();
        $reason->title = 'Toxicity and Insults';
        $reason->points = 50;
        $reason->duration_days = 30;
        $this->em->persist($reason);
        $this->em->flush();

        $engine = new WarningEngine(new DatabaseWarningRepository($this->em), new DatabaseWarningReasonRepository($this->em), new EntityManagerUserRepository($this->em));

        $w1 = $engine->issueWarning((int)$user->id, 1, (int)$reason->id);
        $this->assertSame(50, $engine->getUserActiveWarningPoints((int)$user->id));

        $userRefreshed = $this->em->find(User::class, $user->id);
        $this->assertNotSame('banned', $userRefreshed->status ?? '');

        $w2 = $engine->issueWarning((int)$user->id, 1, (int)$reason->id);
        $this->assertSame(100, $engine->getUserActiveWarningPoints((int)$user->id));
        $this->assertTrue($engine->checkAndEnforceAutoBan((int)$user->id));

        $revoked = $engine->revokeWarning((int)$w2->id, 1);
        $this->assertTrue($revoked);
        $this->assertSame(50, $engine->getUserActiveWarningPoints((int)$user->id));
    }

    public function testItem12UserBlockLimitsAndCapabilities(): void
    {
        $u1 = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $u2 = $this->em->findOneBy(User::class, ['username' => 'novice_user']);
        $this->assertInstanceOf(User::class, $u1);
        $this->assertInstanceOf(User::class, $u2);

        $manager = new UserBlockManager(new DatabaseUserBlockRepository($this->em));
        $manager->setMaxBlocksForRole(2, 5);
        $this->assertSame(5, $manager->getMaxBlocksForRole(2));

        $blocked = $manager->blockUser((int)$u1->id, (int)$u2->id);
        $this->assertTrue($blocked);
        $this->assertTrue($manager->isBlocked((int)$u1->id, (int)$u2->id));

        $list = $manager->getBlockedUserIds((int)$u1->id);
        $this->assertCount(1, $list);
        $this->assertSame((int)$u2->id, $list[0]);

        $unblocked = $manager->unblockUser((int)$u1->id, (int)$u2->id);
        $this->assertTrue($unblocked);
        $this->assertFalse($manager->isBlocked((int)$u1->id, (int)$u2->id));
    }

    public function testItem13MentionNotificationExtraction(): void
    {
        $author = $this->em->findOneBy(User::class, ['username' => 'novice_user']);
        $target = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $author);
        $this->assertInstanceOf(User::class, $target);

        $service = new MentionNotificationService(new EntityManagerUserRepository($this->em));
        $content = 'Hey @anime_fan, check out this recommendation!';

        $notified = $service->processMentions($content, (int)$author->id, 'post', 42);
        $this->assertContains((int)$target->id, $notified);

        $rendered = $service->renderMentions($content);
        $this->assertStringContainsString("<a href='" . route_path('user.profile', ['username' => 'anime_fan', 'id' => (string)$target->id]) . "'", $rendered);
        $this->assertStringContainsString('@anime_fan</a>', $rendered);
    }

    public function testItem14TopicDraftPersistenceAndRecovery(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $draft = new TopicDraft();
        $draft->user_id = (int)$user->id;
        $draft->category_id = 1;
        $draft->title = 'Unpublished Topic Ideas';
        $draft->content = 'Draft content stored securely.';
        $draft->draft_type = 'thread';

        $this->em->persist($draft);
        $this->em->flush();

        $saved = $this->em->findOneBy(TopicDraft::class, ['user_id' => $user->id]);
        $this->assertInstanceOf(TopicDraft::class, $saved);
        $this->assertSame('Unpublished Topic Ideas', $saved->title);
        $this->assertSame('Draft content stored securely.', $saved->content);
    }

    public function testItem15PostRevisionDiffRenderer(): void
    {
        $revision = new PostRevision();
        $revision->post_id = 101;
        $revision->user_id = 1;
        $revision->old_content = "First line text\nSecond original text\nThird line text";
        $revision->new_content = "First line text\nSecond MODIFIED text\nThird line text";
        $revision->edit_reason = 'Corrected typo in paragraph 2';

        $this->em->persist($revision);
        $this->em->flush();

        $persisted = $this->em->findOneBy(PostRevision::class, ['post_id' => 101]);
        $this->assertInstanceOf(PostRevision::class, $persisted);
        $this->assertSame('Corrected typo in paragraph 2', $persisted->edit_reason);

        $diff = new DiffRenderer();
        $html = $diff->renderLineDiff($persisted->old_content, $persisted->new_content);

        $this->assertStringContainsString('diff-container', $html);
        $this->assertStringContainsString('diff-added', $html);
        $this->assertStringContainsString('diff-removed', $html);
        $this->assertStringContainsString('Second MODIFIED text', $html);
    }

    public function testItem16AntiSpamShieldsAndGd2Captcha(): void
    {
        $guard = new RateLimitGuard();
        $allowed = $guard->check('192.168.1.100', 'post_create', 5);
        $this->assertTrue($allowed);

        $detector = new AbuseFingerprintDetector();
        $score = $detector->detectAbuseScore('192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
        $this->assertIsInt($score);
        $this->assertGreaterThanOrEqual(0, $score);

        $captcha = new Gd2CaptchaGenerator();
        $generated = $captcha->generateCaptcha(6);
        $this->assertArrayHasKey('code', $generated);
        $this->assertArrayHasKey('image', $generated);
        $this->assertSame(6, strlen($generated['code']));

        $valid = $captcha->verify($generated['code']);
        $this->assertTrue($valid);

        $invalid = $captcha->verify('WRONG1');
        $this->assertFalse($invalid);
    }

    public function testItem17NotificationSystemAndChannels(): void
    {
        $manager = new NotificationManager(new EntityManagerNotificationRepository($this->em));
        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $sent = $manager->notifyUser((int)$user->id, 'system_announcement', [
            'title' => 'Server Maintenance Notice',
            'message' => 'The forum will undergo maintenance at midnight.',
        ]);
        $this->assertTrue($sent);

        $webPush = new WebPushPlugin();
        $this->assertSame('web_push', $webPush->getSlug());
    }

    public function testItem18HybridCacheManagerOperations(): void
    {
        $cache = new HybridCacheManager();
        $cache->set('cached_stat', 9999, 120);

        $this->assertTrue($cache->has('cached_stat'));
        $this->assertSame(9999, $cache->get('cached_stat'));

        $cache->delete('cached_stat');
        $this->assertFalse($cache->has('cached_stat'));
    }

    public function testItem19SlotRegistryAndDynamicComponentAttachment(): void
    {
        SlotRegistry::clear();

        SlotRegistry::register('profile.sidebar', function (array $context) {
            return "<div class='slot-sidebar-content'>Sidebar for User #{$context['user_id']}</div>";
        }, 10);

        $this->assertTrue(SlotRegistry::hasSlot('profile.sidebar'));

        $rendered = SlotRegistry::render('profile.sidebar', ['user_id' => 42]);
        $this->assertStringContainsString('Sidebar for User #42', $rendered);
        $this->assertStringContainsString('slot-sidebar-content', $rendered);
    }

    public function testItem20GeneralDevelopmentStandardsAndPluginManager(): void
    {
        $manager = new PluginManager();
        $manager->init();
        $plugins = $manager->getPlugins();

        $this->assertNotEmpty($plugins);
        $this->assertArrayHasKey('myanimelist', $plugins);
        $this->assertArrayHasKey('attachment', $plugins);
        $this->assertArrayHasKey('reputation_conceal', $plugins);
        $this->assertArrayHasKey('page_builder', $plugins);
        $this->assertArrayHasKey('newsletter', $plugins);
        $this->assertArrayHasKey('oauth_google', $plugins);
        $this->assertArrayHasKey('profile_decoration', $plugins);
        $this->assertArrayHasKey('warning_system', $plugins);
        $this->assertArrayHasKey('user_block', $plugins);
        $this->assertArrayHasKey('mention', $plugins);
        $this->assertArrayHasKey('topic_draft', $plugins);
        $this->assertArrayHasKey('anti_spam', $plugins);
        $this->assertArrayHasKey('spa_navigation', $plugins);

        $this->assertTrue($manager->isPluginActive('myanimelist'));
        $this->assertTrue($manager->isPluginActive('attachment'));

        $toggled = $manager->toggle('attachment');
        $this->assertFalse($toggled);
        $this->assertFalse($manager->isPluginActive('attachment'));

        $reToggled = $manager->toggle('attachment');
        $this->assertTrue($reToggled);
        $this->assertTrue($manager->isPluginActive('attachment'));
    }

    public function testAutomatedBackupSchedulingAndPruning(): void
    {
        $backupDir = sys_get_temp_dir() . '/backups_schedule_test_' . uniqid();
        mkdir($backupDir, 0777, true);

        $manager = new BackupManager($backupDir, $this->connection);
        $manager->updateScheduleSettings('daily', 7, true);

        $settings = $manager->getScheduleSettings();
        $this->assertSame('daily', $settings['schedule']);
        $this->assertSame(7, $settings['retention_days']);
        $this->assertTrue($settings['include_uploads']);

        $executed = $manager->runScheduledBackupIfNeeded();
        $this->assertNotNull($executed);
        $this->assertArrayHasKey('filename', $executed);

        $secondRun = $manager->runScheduledBackupIfNeeded();
        $this->assertNull($secondRun);

        $pruned = $manager->pruneOldBackups(0);
        $this->assertGreaterThanOrEqual(1, $pruned);

        @rmdir($backupDir);
    }

    public function testCrossDatabasePortabilityForWarningsAndBlocks(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'novice_user']);
        $this->assertInstanceOf(User::class, $user);

        $reason = new WarningReason();
        $reason->title = 'Portability test reason';
        $reason->points = 30;
        $reason->duration_days = 10;
        $this->em->persist($reason);
        $this->em->flush();

        $engine = new WarningEngine(new DatabaseWarningRepository($this->em), new DatabaseWarningReasonRepository($this->em), new EntityManagerUserRepository($this->em));
        $engine->issueWarning((int)$user->id, 1, (int)$reason->id);
        $points = $engine->getUserActiveWarningPoints((int)$user->id);
        $this->assertSame(30, $points);

        $blockManager = new UserBlockManager(new DatabaseUserBlockRepository($this->em));
        $blockManager->setMaxBlocksForRole(3, 100);
        $this->assertSame(100, $blockManager->getMaxBlocksForRole(3));

        $blockManager->setMaxBlocksForRole(3, 200);
        $this->assertSame(200, $blockManager->getMaxBlocksForRole(3));
    }

    public function testProfileAndThreadSlotsFullIntegration(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        SlotRegistry::register('profile.header', ProfileBannerComponent::class);
        SlotRegistry::register('user.avatar', AvatarFrameComponent::class);

        $renderedHeader = SlotRegistry::render('profile.header', [
            'banner_url' => 'https://cdn.example.com/banner.jpg',
            'username' => $user->username,
        ]);
        $this->assertIsString($renderedHeader);

        $renderedAvatar = SlotRegistry::render('user.avatar', [
            'avatar_url' => 'https://example.com/avatar.jpg',
            'size' => 'lg',
        ]);
        $this->assertIsString($renderedAvatar);
        $this->assertStringContainsString('avatar.jpg', $renderedAvatar);

        $spaAssetPath = dirname(__DIR__, 2) . '/public/assets/js/spa-navigation.js';
        $this->assertFileExists($spaAssetPath);
        $content = file_get_contents($spaAssetPath);
        $this->assertStringContainsString('__spaEngineInitialized', (string)$content);
    }
}
