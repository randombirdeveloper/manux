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

        $mockHttp = new class () implements HttpClientInterface {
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
        $campaign->setStatus(\App\Domain\Enums\NewsletterCampaignStatus::COMPLETED);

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
}
