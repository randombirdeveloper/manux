<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\DiffRendererInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Cache\HybridCacheManager;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Domain\Entities\Category;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManager;
use App\Infrastructure\Services\BackupManager;
use App\Infrastructure\Services\DiffRenderer;
use App\Notifications\NotificationPreference;
use App\Plugins\AttachmentPlugin\AttachmentPlugin;
use App\Plugins\MentionPlugin\Services\MentionNotificationService;
use App\Plugins\MyAnimeListPlugin\MyAnimeListPlugin;
use App\Plugins\PageBuilderPlugin\Entities\CustomPage;
use App\Plugins\PageBuilderPlugin\Services\CustomPageRenderer;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ReputationContentConcealPlugin\Services\ConcealEngine;
use App\Plugins\SpaNavigationPlugin\SpaNavigationPlugin;
use App\Plugins\TopicDraftPlugin\Entities\TopicDraft;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\View\SlotRegistry;
use PHPUnit\Framework\TestCase;

class PlanAuditVerificationTest extends TestCase
{
    private EntityStoreInterface $em;

    protected function setUp(): void
    {
        parent::setUp();
        $this->em = app(EntityStoreInterface::class);
        if (!app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            app()->singleton(\App\Application\Contracts\PrincipalAuthorizationInterface::class, fn () => new \App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization($this->em));
        }
    }

    public function testItem1MyAnimeListPluginSlotAndAttach(): void
    {
        $plugin = new MyAnimeListPlugin();
        $plugin->boot(app());
        $this->assertTrue(MyAnimeListPlugin::isAttached());
        $this->assertTrue(SlotRegistry::hasSlot('profile.sidebar'));
        $this->assertTrue(SlotRegistry::hasSlot('profile.tabs'));

        $plugin->detach();
        $this->assertFalse(MyAnimeListPlugin::isAttached());
        $plugin->boot(app());
    }

    public function testItem2AttachmentPluginAttachAndSlots(): void
    {
        $plugin = new AttachmentPlugin();
        $plugin->boot(app());
        $this->assertTrue(AttachmentPlugin::isAttached());
        $this->assertTrue(SlotRegistry::hasSlot('post.attachments'));
        $this->assertTrue(SlotRegistry::hasSlot('thread.attachments'));
    }

    public function testItem3ReputationConcealEngine(): void
    {
        $engine = new ConcealEngine();
        $raw = '[hide score=50]Secret Info[/hide]';

        $hiddenResult = $engine->filterContent($raw, 10, 2);
        $this->assertStringContainsString('concealed-locked-card', $hiddenResult);
        $this->assertStringNotContainsString('Secret Info', $hiddenResult);

        $visibleResult = $engine->filterContent($raw, 60, 2);
        $this->assertStringContainsString('Secret Info', $visibleResult);
    }

    public function testItem4PageBuilderCustomPageRenderer(): void
    {
        $page = new CustomPage();
        $page->title = 'About Us';
        $page->slug = 'about-us';
        $page->meta_title = 'About Page Meta';
        $page->content_json = json_encode([
            [
                'type' => 'heading',
                'level' => 2,
                'content' => 'Welcome to our community',
            ],
            [
                'type' => 'text',
                'content' => 'This is a custom built page.',
            ]
        ], JSON_THROW_ON_ERROR);

        $this->em->save($page);

        $renderer = new CustomPageRenderer();
        $html = $renderer->renderPage($page);

        $this->assertStringContainsString('Welcome to our community', $html);
        $this->assertStringContainsString('This is a custom built page.', $html);
    }

    public function testItem5SpaNavigationPluginRegistration(): void
    {
        $plugin = new SpaNavigationPlugin();
        $plugin->boot(app());
        $this->assertTrue(SpaNavigationPlugin::isAttached());
    }

    public function testItem8BackupManagerScheduleAndPrune(): void
    {
        $backupManager = new BackupManager();
        $settings = $backupManager->getScheduleSettings();
        $this->assertArrayHasKey('schedule', $settings);
        $this->assertArrayHasKey('retention_days', $settings);

        $backupManager->updateScheduleSettings('daily', 15, true);
        $updated = $backupManager->getScheduleSettings();
        $this->assertSame('daily', $updated['schedule']);
        $this->assertSame(15, $updated['retention_days']);
        $this->assertTrue($updated['include_uploads']);
    }

    public function testItem9ThreadPrefixAutoLockAndPinOnCreation(): void
    {
        $cat = new Category();
        $cat->name = 'General Discussion';
        $cat->slug = 'general-' . uniqid();
        $this->em->save($cat);

        $prefix = new ThreadPrefix();
        $prefix->name = 'Resolved';
        $prefix->slug = 'resolved-' . uniqid();
        $prefix->auto_lock = true;
        $prefix->auto_pin = true;
        $this->em->save($prefix);

        $cmd = new CreateThreadCommand(
            category_id: (int)$cat->id,
            user_id: 1,
            title: 'Issue solved title',
            content: 'Detailed discussion content.',
            prefix_id: (int)$prefix->id
        );

        $handler = new CreateThreadHandler(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            null,
            null,
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository($this->em)
        );
        $thread = $handler->handle($cmd);

        $this->assertSame((int)$prefix->id, $thread->prefix_id);
        $this->assertTrue((bool)$thread->is_locked);
        $this->assertTrue((bool)$thread->is_pinned);
    }

    public function testItem9ThreadApiControllerPrefixUpdate(): void
    {
        $cat = new Category();
        $cat->name = 'Tech Support';
        $cat->slug = 'tech-' . uniqid();
        $this->em->save($cat);

        $prefix = new ThreadPrefix();
        $prefix->name = 'Locked Announcement';
        $prefix->slug = 'locked-ann-' . uniqid();
        $prefix->auto_lock = true;
        $this->em->save($prefix);

        $controller = new ThreadApiController(new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em));

        $storeReq = (new Psr7Request('POST', route_path('api.v1.post.threads'), [], json_encode([
            'category_id' => $cat->id,
            'title' => 'API Thread with Prefix',
            'content' => 'Content here for thread.',
            'prefix_id' => $prefix->id,
        ])))->withAttribute('auth_user_id', 1);

        $storeResp = $controller->store($storeReq);
        $this->assertSame(201, $storeResp->getStatusCode());

        $decoded = json_decode((string)$storeResp->getBody(), true);
        $threadId = (int)($decoded['data']['data']['id'] ?? $decoded['data']['id']);

        $saved = $this->em->find(Thread::class, $threadId);
        $this->assertInstanceOf(Thread::class, $saved);
        $this->assertSame((int)$prefix->id, $saved->prefix_id);
        $this->assertTrue((bool)$saved->is_locked);
    }

    public function testItem10ProfileDecorationPluginEntities(): void
    {
        $frame = new AvatarFrame();
        $frame->name = 'Gold Champion Frame';
        $frame->asset_path = '/frames/gold-champion.png';
        $frame->css_class = 'border-amber-400';
        $frame->is_active = true;
        $this->em->save($frame);

        $saved = $this->em->find(AvatarFrame::class, $frame->id);
        $this->assertInstanceOf(AvatarFrame::class, $saved);
        $this->assertSame('Gold Champion Frame', $saved->name);
    }

    public function testItem11WarningSystemPointsAndAutoBan(): void
    {
        $user = new User();
        $user->username = 'warn_test_user_' . uniqid();
        $user->email = 'warn_test_' . uniqid() . '@example.com';
        $user->password_hash = 'secret';
        $this->em->save($user);

        $reason = new WarningReason();
        $reason->title = 'Severe Spamming';
        $reason->points = 60;
        $reason->duration_days = 30;
        $this->em->save($reason);
        $warningRepo = new \App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningRepository($this->em);
        $reasonRepo = new \App\Modules\Moderation\Infrastructure\Persistence\DatabaseWarningReasonRepository($this->em);
        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);
        $engine = new WarningEngine($warningRepo, $reasonRepo, $userRepo);

        $warning1 = $engine->issueWarning((int)$user->id, 1, (int)$reason->id);
        $this->assertSame(60, $warning1->points);
        $this->assertSame(60, $engine->getUserActivePoints((int)$user->id));

        $freshUser = $this->em->find(User::class, $user->id);
        $this->assertTrue((bool)$freshUser->is_active);

        $warning2 = $engine->issueWarning((int)$user->id, 1, (int)$reason->id);
        $this->assertSame(120, $engine->getUserActivePoints((int)$user->id));

        $bannedUser = $this->em->find(User::class, $user->id);
        $this->assertFalse((bool)$bannedUser->is_active);
    }

    public function testItem12UserBlockPluginManagerAndLimits(): void
    {
        $manager = new UserBlockManager();
        $manager->setMaxBlocksForRole(2, 5);
        $this->assertSame(5, $manager->getMaxBlocksForRole(2));

        $manager->blockUser(100, 200, 2);
        $this->assertTrue($manager->isBlockedBy(100, 200));
        $this->assertFalse($manager->isBlockedBy(200, 100));

        $manager->unblockUser(100, 200);
        $this->assertFalse($manager->isBlockedBy(100, 200));
    }

    public function testItem13MentionNotificationService(): void
    {
        $author = new User();
        $author->username = 'author_' . uniqid();
        $author->email = 'author_' . uniqid() . '@example.com';
        $author->password_hash = 'secret';
        $this->em->save($author);

        $target = new User();
        $target->username = 'targetuser_' . uniqid();
        $target->email = 'target_' . uniqid() . '@example.com';
        $target->password_hash = 'secret';
        $this->em->save($target);

        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);
        $mentionService = new MentionNotificationService($userRepo);
        $content = "Hey @{$target->username}, check this out!";

        $notified = $mentionService->processMentions($content, (int)$author->id, 'post', 10);
        $this->assertContains((int)$target->id, $notified);

        $rendered = $mentionService->renderMentions($content);
        $this->assertStringContainsString("href='/user/{$target->username}-{$target->id}'", $rendered);
    }

    public function testItem14TopicDraftEntityStorage(): void
    {
        $draft = new TopicDraft();
        $draft->user_id = 1;
        $draft->draft_type = 'thread';
        $draft->title = 'Draft Title In Progress';
        $draft->content = 'Draft body text saved in database.';
        $this->em->save($draft);

        $found = $this->em->findOneBy(TopicDraft::class, ['user_id' => 1, 'draft_type' => 'thread']);
        $this->assertInstanceOf(TopicDraft::class, $found);
        $this->assertSame('Draft Title In Progress', $found->title);
    }

    public function testItem15PostEditHistoryRecordingAndDiffApi(): void
    {
        $cat = new Category();
        $cat->name = 'History Cat';
        $cat->slug = 'hist-cat-' . uniqid();
        $this->em->save($cat);

        $thread = new Thread();
        $thread->category_id = (int)$cat->id;
        $thread->user_id = 1;
        $thread->title = 'Thread for Revision';
        $thread->slug = 'thread-rev-' . uniqid();
        $this->em->save($thread);

        $post = new Post();
        $post->thread_id = (int)$thread->id;
        $post->user_id = 1;
        $post->content = "First line of content\nSecond line of content";
        $this->em->save($post);

        $controller = new PostApiController(new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em));

        $updateReq = (new Psr7Request('PUT', '/api/v1/posts/' . $post->id, [], json_encode([
            'content' => "First line of content\nModified second line\nThird line added",
            'reason' => 'Fixing typo and adding detail',
        ])))->withAttribute('auth_user_id', 1);

        $updateResp = $controller->update($updateReq, (int)$post->id);
        $this->assertSame(200, $updateResp->getStatusCode());

        $revisionsReq = (new Psr7Request('GET', '/api/v1/posts/' . $post->id . '/revisions'))->withAttribute('auth_user_id', 1);
        $revisionsResp = $controller->revisions($revisionsReq, (int)$post->id);
        $this->assertSame(200, $revisionsResp->getStatusCode());

        $revisionsData = json_decode((string)$revisionsResp->getBody(), true);
        $this->assertNotEmpty($revisionsData['data']);
        $firstRev = $revisionsData['data'][0];
        $this->assertSame('Fixing typo and adding detail', $firstRev['edit_reason']);

        $detailReq = (new Psr7Request('GET', '/api/v1/posts/' . $post->id . '/revisions/' . $firstRev['id']))->withAttribute('auth_user_id', 1);
        $detailResp = $controller->revisionDetail($detailReq, (int)$post->id, (int)$firstRev['id']);
        $this->assertSame(200, $detailResp->getStatusCode());

        $detailData = json_decode((string)$detailResp->getBody(), true);
        $this->assertArrayHasKey('line_diff_html', $detailData['data']);
        $this->assertStringContainsString('diff-added', $detailData['data']['line_diff_html']);
    }

    public function testItem17NotificationApiControllerEnhancements(): void
    {
        $userId = 777;

        $n1 = new NotificationEntity();
        $n1->user_id = $userId;
        $n1->type = 'reply';
        $n1->data = json_encode(['source_type' => 'user', 'message' => 'User reply message']);
        $this->em->save($n1);

        $n2 = new NotificationEntity();
        $n2->user_id = $userId;
        $n2->type = 'system_alert';
        $n2->data = json_encode(['source_type' => 'admin', 'message' => 'Admin announcement']);
        $this->em->save($n2);

        $notifRepo = new \App\Infrastructure\Persistence\EntityManagerNotificationRepository($this->em);
        $controller = new NotificationApiController($notifRepo);

        $countReq = (new Psr7Request('GET', route_path('api.v1.get.notifications.unread_count')))->withAttribute('auth_user_id', $userId);
        $countResp = $controller->unreadCount($countReq);
        $this->assertSame(200, $countResp->getStatusCode());
        $countData = json_decode((string)$countResp->getBody(), true);
        $this->assertSame(2, $countData['data']['unread_count']);

        $adminFilterReq = (new Psr7Request('GET', route_path('api.v1.get.notifications') . '?source=admin', [], '', ['source' => 'admin']))->withAttribute('auth_user_id', $userId);
        $adminFilterResp = $controller->index($adminFilterReq);
        $adminData = json_decode((string)$adminFilterResp->getBody(), true);
        $this->assertCount(1, $adminData['data']);
        $this->assertSame('system_alert', $adminData['data'][0]['type']);

        $prefReq = (new Psr7Request('POST', route_path('api.v1.post.notifications.preferences'), [], json_encode([
            'mail' => false,
            'database' => true,
            'broadcast' => false,
        ])))->withAttribute('auth_user_id', $userId);
        $prefResp = $controller->updatePreferences($prefReq);
        $this->assertSame(200, $prefResp->getStatusCode());
        $prefData = json_decode((string)$prefResp->getBody(), true);
        $this->assertFalse($prefData['data']['mail']);
        $this->assertTrue($prefData['data']['database']);

        $markAllReq = (new Psr7Request('POST', route_path('api.v1.post.notifications.mark_all_read')))->withAttribute('auth_user_id', $userId);
        $markAllResp = $controller->markAllAsRead($markAllReq);
        $this->assertSame(200, $markAllResp->getStatusCode());

        $countResp2 = $controller->unreadCount($countReq);
        $countData2 = json_decode((string)$countResp2->getBody(), true);
        $this->assertSame(0, $countData2['data']['unread_count']);
    }

    public function testItem18HybridCacheManager(): void
    {
        $cache = new HybridCacheManager();
        $cache->set('test_key', 'cached_value', 60);
        $this->assertSame('cached_value', $cache->get('test_key'));

        $computed = $cache->remember('remember_key', 60, static fn () => 'computed_result');
        $this->assertSame('computed_result', $computed);

        $cache->delete('test_key');
        $this->assertNull($cache->get('test_key'));
    }

    public function testCreateThreadPreservesDashesAndSqlKeywordsWithoutDestructiveFiltering(): void
    {
        $cat = new Category();
        $cat->name = 'Dev Tech';
        $cat->slug = 'dev-tech-' . uniqid();
        $this->em->save($cat);

        $cmd = new CreateThreadCommand(
            category_id: (int)$cat->id,
            user_id: 1,
            title: 'CLI args and SQL tutorial',
            content: 'Detailed guide: use --help and --version with SELECT * FROM users; also A & B with <div>tag</div>'
        );

        $handler = new CreateThreadHandler(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            null,
            null,
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em)
        );
        $thread = $handler->handle($cmd);

        $this->assertSame('Detailed guide: use --help and --version with SELECT * FROM users; also A & B with <div>tag</div>', $thread->content);

        $posts = (new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em))->findByThread((int)$thread->id, 1);
        $this->assertNotEmpty($posts);
        $this->assertSame('Detailed guide: use --help and --version with SELECT * FROM users; also A & B with <div>tag</div>', $posts[0]->content);
    }

    public function testUpdateThreadSynchronizesFirstPostContent(): void
    {
        $cat = new Category();
        $cat->name = 'General QA';
        $cat->slug = 'general-qa-' . uniqid();
        $this->em->save($cat);

        $thread = new Thread();
        $thread->category_id = (int)$cat->id;
        $thread->user_id = 1;
        $thread->title = 'Original Topic Title';
        $thread->content = 'Original initial topic post content';
        $thread->slug = 'original-topic-title-' . uniqid();
        $this->em->save($thread);

        $postRepo = new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em);
        $post = new Post();
        $post->thread_id = (int)$thread->id;
        $post->user_id = 1;
        $post->content = 'Original initial topic post content';
        $postRepo->save($post);

        $auth = new \Tests\Support\FakeAuthorization();
        $auth->allow(1, 'thread.edit_any');

        $updateCmd = new \App\Cqrs\Commands\UpdateThreadCommand(
            (int)$thread->id,
            1,
            (int)$cat->id,
            'Edited Topic Title',
            'Edited and updated topic post content with --clean text',
            null,
            false,
            false
        );

        $handler = new \App\Cqrs\Commands\UpdateThreadHandler(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            null,
            $auth,
            null,
            null,
            null,
            $postRepo
        );

        $updatedThread = $handler->handle($updateCmd);
        $this->assertSame('Edited Topic Title', $updatedThread->title);
        $this->assertSame('Edited and updated topic post content with --clean text', $updatedThread->content);

        $refreshedPosts = $postRepo->findByThread((int)$thread->id, 1);
        $this->assertNotEmpty($refreshedPosts);
        $this->assertSame('Edited and updated topic post content with --clean text', $refreshedPosts[0]->content);
    }

    public function testDashboardQueryServiceHealthStatusReturnsOperationalMetrics(): void
    {
        $dashboardService = new \App\Application\Admin\Dashboard\DashboardQueryService(
            new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em),
            new \App\Infrastructure\Persistence\EntityReportRepository($this->em)
        );

        $health = $dashboardService->getHealthStatus();
        $this->assertIsArray($health);
        $this->assertArrayHasKey('percentage', $health);
        $this->assertArrayHasKey('status', $health);
        $this->assertArrayHasKey('database', $health);
        $this->assertArrayHasKey('cache', $health);
        $this->assertArrayHasKey('storage', $health);
        $this->assertArrayHasKey('search', $health);
        $this->assertTrue($health['database']['status']);
        $this->assertGreaterThanOrEqual(75, $health['percentage']);
    }
}
