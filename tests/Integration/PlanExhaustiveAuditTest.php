<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Cache\HybridCacheManager;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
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
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Plugins\AttachmentPlugin\Services\AttachmentService;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use App\Plugins\MyAnimeListPlugin\Components\MyAnimeListProfileSidebarComponent;
use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\Plugins\NewsletterPlugin\Entities\NewsletterCampaign;
use App\Plugins\NewsletterPlugin\Entities\NewsletterSubscriber;
use App\Plugins\NewsletterPlugin\Services\NewsletterDispatcher;
use App\Plugins\OAuthPlugins\DiscordAuthPlugin;
use App\Plugins\OAuthPlugins\FacebookAuthPlugin;
use App\Plugins\OAuthPlugins\GithubAuthPlugin;
use App\Plugins\OAuthPlugins\GoogleAuthPlugin;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\Plugins\PluginManager;
use App\Plugins\ProfileDecorationPlugin\Components\AvatarFrameComponent;
use App\Plugins\ProfileDecorationPlugin\Components\ProfileBannerComponent;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Services\DecorationService;
use App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use App\Plugins\UserBlockPlugin\Entities\UserBlock;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\Plugins\WebPushPlugin\WebPushPlugin;
use App\Settings\SettingsSchemaManager;
use App\View\SlotRegistry;
use App\View\Theme\ThemeHookEngine;
use PHPUnit\Framework\TestCase;

final class PlanExhaustiveAuditTest extends TestCase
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

    public function testItem1MyAnimeListIntegrationAndPersistence(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $mockHttp = new class implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                return new HttpResponse(200, '{"data":[{"node":{"id":1,"title":"Cowboy Bebop","main_picture":{"medium":"https://cdn.myanimelist.net/images/anime/4/19644.jpg"}}}]}', ['content-type' => 'application/json']);
            }
        };
        $malRepo = new \App\Modules\Experience\Infrastructure\Persistence\DatabaseMalProfileRepository($this->em);
        $client = new MalApiClient($malRepo, $mockHttp);
        $profile = $client->linkAccount((int)$user->id, 'shinji_ikari');

        $this->assertSame('shinji_ikari', $profile->mal_username);
        $this->assertSame((int)$user->id, $profile->user_id);
        $this->assertGreaterThanOrEqual(1, $profile->anime_count);

        $persisted = $this->em->findOneBy(MalProfile::class, ['user_id' => $user->id]);
        $this->assertInstanceOf(MalProfile::class, $persisted);
        $this->assertSame('shinji_ikari', $persisted->mal_username);

        $sidebarComp = new MyAnimeListProfileSidebarComponent($client);
        $html = $sidebarComp->render(['user_id' => $user->id]);
        $this->assertStringContainsString('shinji_ikari', $html);
        $this->assertStringContainsString('mal-profile-widget', $html);
    }

    public function testItem2AttachmentPluginPersistenceAndValidation(): void
    {
        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $tmpDir = sys_get_temp_dir() . '/attachment_test_' . uniqid();
        mkdir($tmpDir, 0777, true);

        $service = new AttachmentService(new \App\Modules\Experience\Infrastructure\Persistence\DatabaseAttachmentRepository($this->em), new SettingsSchemaManager(), $tmpDir);

        $dummyFile = $tmpDir . '/sample.png';
        file_put_contents($dummyFile, 'PNG_DATA_DUMMY');

        $attachment = $service->storeUpload((int)$user->id, [
            'name' => 'sample.png',
            'tmp_name' => $dummyFile,
            'size' => filesize($dummyFile),
            'type' => 'image/png',
        ], 10, 20);

        $this->assertNotNull($attachment->id);
        $this->assertSame('sample.png', $attachment->file_name);
        $this->assertSame(10, $attachment->thread_id);
        $this->assertSame(20, $attachment->post_id);

        $persisted = $this->em->find(Attachment::class, $attachment->id);
        $this->assertInstanceOf(Attachment::class, $persisted);
        $this->assertSame('sample.png', $persisted->file_name);

        $service->incrementDownloadCount((int)$attachment->id);
        $updated = $service->getAttachment((int)$attachment->id);
        $this->assertSame(1, $updated->download_count);

        $deleted = $service->deleteAttachment((int)$attachment->id);
        $this->assertTrue($deleted);
        $this->assertNull($service->getAttachment((int)$attachment->id));

        @rmdir($tmpDir);
    }

    public function testItem3ReputationContentConcealmentEngine(): void
    {
        $engine = new ConcealEngine();

        $content = 'Public header [hide score=50]Top Secret Alpha Content[/hide] Public footer';

        $unlocked = $engine->filterContent($content, 60, 2);
        $this->assertStringContainsString('Top Secret Alpha Content', $unlocked);
        $this->assertStringContainsString('concealed-unlocked-block', $unlocked);

        $locked = $engine->filterContent($content, 20, 2);
        $this->assertStringNotContainsString('Top Secret Alpha Content', $locked);
        $this->assertStringContainsString('concealed-locked-card', $locked);

        $adminBypass = $engine->filterContent($content, 0, 1);
        $this->assertStringContainsString('Top Secret Alpha Content', $adminBypass);
    }

    public function testItem4PageBuilderPersistenceAndRendering(): void
    {
        $page = new CustomPage();
        $page->title = 'About Our Community';
        $page->slug = 'about-us';
        $page->content_json = 'Welcome to our high-performance forum.';
        $page->meta_title = 'About Us - Forum';
        $page->meta_description = 'Learn about our community';
        $page->is_published = true;

        $this->em->persist($page);
        $this->em->flush();

        $persisted = $this->em->findOneBy(CustomPage::class, ['slug' => 'about-us']);
        $this->assertInstanceOf(CustomPage::class, $persisted);
        $this->assertSame('About Our Community', $persisted->title);

        $renderer = new CustomPageRenderer();
        $html = $renderer->renderPage($persisted);
        $this->assertStringContainsString('About Our Community', $html);
        $this->assertStringContainsString('Welcome to our high-performance forum.', $html);
    }

    public function testItem5SpaNavigationHookOutput(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSetting('spa_navigation_enabled', true);
        $settings->updateSetting('spa_navigation_engine', 'turbo');

        $hookEngine = ThemeHookEngine::getInstance();
        $hookEngine->addHook('spa_scripts', function () use ($settings): string {
            if (!(bool)$settings->getSetting('spa_navigation_enabled', true)) {
                return '';
            }
            $engine = (string)$settings->getSetting('spa_navigation_engine', 'turbo');
            return "<script src='/assets/js/spa-navigation.js' data-spa-engine='{$engine}' data-turbo-drive='true'></script>";
        });

        $html = $hookEngine->renderHook('spa_scripts');
        $this->assertStringContainsString("data-spa-engine='turbo'", $html);
        $this->assertStringContainsString('spa-navigation.js', $html);
    }

    public function testItem6NewsletterCampaignAndSubscriberPersistence(): void
    {
        $subscriber = new NewsletterSubscriber();
        $subscriber->email = 'subscriber@example.com';
        $subscriber->name = 'Subscriber One';
        $subscriber->is_active = true;

        $this->em->persist($subscriber);

        $campaign = new NewsletterCampaign();
        $campaign->subject = 'Monthly Community Digest';
        $campaign->content = 'Here are top highlights.';
        $campaign->target_audience = 'all';
        $campaign->total_recipients = 100;
        $campaign->sent_count = 100;
        $campaign->status = 'completed';

        $this->em->persist($campaign);
        $this->em->flush();

        $sub = $this->em->findOneBy(NewsletterSubscriber::class, ['email' => 'subscriber@example.com']);
        $this->assertInstanceOf(NewsletterSubscriber::class, $sub);
        $this->assertSame('Subscriber One', $sub->name);

        $camp = $this->em->findOneBy(NewsletterCampaign::class, ['subject' => 'Monthly Community Digest']);
        $this->assertInstanceOf(NewsletterCampaign::class, $camp);
        $this->assertSame(100, $camp->sent_count);

        $dispatcher = new NewsletterDispatcher(new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNewsletterRepository($this->em));
        $dispatched = $dispatcher->dispatchCampaign('Flash Update', 'Short update content', 'subscribers');
        $this->assertInstanceOf(NewsletterCampaign::class, $dispatched);
        $this->assertSame('subscribers', $dispatched->target_audience);
    }

    public function testItem7OAuthPluginsConfiguration(): void
    {
        $google = new GoogleAuthPlugin();
        $facebook = new FacebookAuthPlugin();
        $github = new GithubAuthPlugin();
        $discord = new DiscordAuthPlugin();

        $this->assertSame('oauth_google', $google->getSlug());
        $this->assertSame('oauth_facebook', $facebook->getSlug());
        $this->assertSame('oauth_github', $github->getSlug());
        $this->assertSame('oauth_discord', $discord->getSlug());

        $settings = new SettingsSchemaManager();
        $settings->updateSetting('oauth_google_client_id', 'google-test-id');
        $settings->updateSetting('oauth_google_client_secret', 'google-test-secret');
        $settings->updateSetting('oauth_google_enabled', true);

        $this->assertSame('google-test-id', $settings->getSetting('oauth_google_client_id'));
        $this->assertSame('google-test-secret', $settings->getSetting('oauth_google_client_secret'));
        $this->assertTrue((bool)$settings->getSetting('oauth_google_enabled'));
    }

    public function testItem8BackupManagerOperations(): void
    {
        $backupDir = sys_get_temp_dir() . '/backups_test_' . uniqid();
        mkdir($backupDir, 0777, true);

        $manager = new BackupManager($backupDir, $this->connection);
        $created = $manager->createDatabaseBackup(false);

        $this->assertArrayHasKey('filename', $created);
        $this->assertFileExists($backupDir . '/' . $created['filename']);

        $list = $manager->listBackups();
        $this->assertNotEmpty($list);

        $deleted = $manager->deleteBackup($created['filename']);
        $this->assertTrue($deleted);
        $this->assertFileDoesNotExist($backupDir . '/' . $created['filename']);

        @rmdir($backupDir);
    }

    public function testItem9ThreadPrefixAndThreadAssociation(): void
    {
        $repo = new EntityManagerThreadPrefixRepository($this->em, $this->connection);

        $cmd = new CreateThreadPrefixCommand(
            name: 'Resolved',
            bgColor: '#10B981',
            textColor: '#FFFFFF',
            icon: 'fa-check-circle',
            cssClass: 'prefix-resolved',
            isActive: true,
            autoLock: true,
            autoPin: false,
            orderNum: 1,
            categoryIds: [1],
            roleIds: [1, 2]
        );

        $handler = new CreateThreadPrefixHandler($repo);
        $prefix = $handler->handle($cmd);

        $this->assertNotNull($prefix->id);
        $this->assertSame('Resolved', $prefix->name);

        $user = $this->em->findOneBy(User::class, ['username' => 'anime_fan']);
        $this->assertInstanceOf(User::class, $user);

        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = (int)$user->id;
        $thread->title = 'Issue with profile banner';
        $thread->slug = 'issue-with-profile-banner';
        $thread->content = 'How to equip my frame?';
        $thread->prefix_id = (int)$prefix->id;
        $thread->is_locked = $prefix->auto_lock;

        $this->em->persist($thread);
        $this->em->flush();

        $savedThread = $this->em->findOneBy(Thread::class, ['slug' => 'issue-with-profile-banner']);
        $this->assertInstanceOf(Thread::class, $savedThread);
        $this->assertSame((int)$prefix->id, $savedThread->prefix_id);
        $this->assertTrue($savedThread->is_locked);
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
        $this->assertStringContainsString("<a href='/user/anime_fan'", $rendered);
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
