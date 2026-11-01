<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Discovery\Application\Service\FeedExcerptService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedSessionManager;
use App\Modules\Discovery\Application\Service\FeedTelemetryService;
use App\Exceptions\HttpException;
use PHPUnit\Framework\TestCase;

class DiscoveryFeedAlgorithmTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DiscoveryFeedQueryService $feedService;
    private FeedPreferenceService $preferenceService;
    private FeedTelemetryService $telemetryService;
    private FeedSessionManager $sessionManager;
    private \App\Auth\RbacEngine $rbac;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 4, 'name' => 'member', 'slug' => 'member', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 5, 'name' => 'guest', 'slug' => 'guest', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'alice', 'email' => 'alice@example.com', 'password_hash' => 'hash', 'role_id' => 4, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $pdo = $this->connection->getPdo();
        $pId = $pdo->query("SELECT id FROM permissions WHERE slug = 'feed.discover.view'")->fetchColumn();
        if ($pId) {
            $pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES (4, {$pId})");
        }

        $this->em->tableUpsert('categories', ['id' => 1, 'name' => 'Technology', 'slug' => 'tech', 'order_position' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('categories', ['id' => 2, 'name' => 'Design', 'slug' => 'design', 'order_position' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        for ($i = 1; $i <= 30; $i++) {
            $catId = ($i % 2 === 0) ? 2 : 1;
            $this->em->tableUpsert('threads', [
                'id' => $i,
                'category_id' => $catId,
                'user_id' => 1,
                'title' => "Discovery Topic {$i}",
                'slug' => "discovery-topic-{$i}",
                'content' => "Bu {$i}. konunun detaylı içeriğidir. Güvenli özet için hazırlanmıştır.",
                'views' => $i * 10,
                'created_at' => $now,
                'updated_at' => $now,
            ], ['id']);
        }

        $this->preferenceService = new FeedPreferenceService($this->em);
        $this->sessionManager = new FeedSessionManager($this->em, null, $this->preferenceService);

        $this->rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $this->rbac->method('roleHasPermission')->willReturnCallback(function (int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\BackedEnum|string $perm) {
            $slug = $perm instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $perm->key() : ($perm instanceof \BackedEnum ? (string)$perm->value : (string)$perm);
            return ($slug === 'feed.discover.view' || $slug === \App\Domain\Enums\SystemCapability::FEED_DISCOVER_VIEW->value) && in_array($roleId, [1, 4], true);
        });

        $this->feedService = new DiscoveryFeedQueryService($this->em, $this->sessionManager, new FeedExcerptService(), $this->rbac);
        $this->telemetryService = new FeedTelemetryService($this->em, $this->preferenceService);
    }

    public function testUnauthorizedRoleCannotAccessFeed(): void
    {
        $this->expectException(\App\Exceptions\ForbiddenException::class);

        $this->feedService->getFeed('default', 1, 99, null, 10);
    }

    public function testGetFeedReturnsSanitizedCardsAndPagination(): void
    {
        $feed = $this->feedService->getFeed('default', 1, 4, null, 10);

        self::assertArrayHasKey('items', $feed);
        self::assertCount(10, $feed['items']);
        self::assertTrue($feed['has_more']);
        self::assertNotNull($feed['next_cursor']);

        $first = $feed['items'][0];
        self::assertArrayHasKey('thread_id', $first);
        self::assertArrayHasKey('title', $first);
        self::assertArrayHasKey('safe_excerpt', $first);
        self::assertArrayHasKey('author', $first);
        self::assertArrayHasKey('category', $first);
        self::assertArrayHasKey('stats', $first);
        self::assertArrayHasKey('reason_code', $first);

        $feedPage2 = $this->feedService->getFeed('default', 1, 4, $feed['next_cursor'], 10);
        self::assertArrayHasKey('items', $feedPage2);
        self::assertCount(10, $feedPage2['items']);

        $page1Ids = array_column($feed['items'], 'thread_id');
        $page2Ids = array_column($feedPage2['items'], 'thread_id');
        $intersect = array_intersect($page1Ids, $page2Ids);
        self::assertEmpty($intersect, 'No topics should repeat across consecutive feed pages in the same session');
    }

    public function testCursorTamperingDetection(): void
    {
        $cursor = $this->sessionManager->encodeCursor('session_123', 20);
        $decoded = $this->sessionManager->decodeCursor($cursor);
        self::assertNotNull($decoded);
        self::assertSame('session_123', $decoded['session_id']);
        self::assertSame(20, $decoded['rank_position']);

        $tampered = base64_encode('session_123:20:' . time() . ':invalid_hash');
        $decodedTampered = $this->sessionManager->decodeCursor($tampered);
        self::assertNull($decodedTampered);
    }

    public function testUserPreferencesAndLearningReset(): void
    {
        $prefs = $this->preferenceService->getPreferences('default', 1);
        self::assertEquals(0.30, $prefs['discovery_ratio']);
        self::assertTrue($prefs['learn_from_behavior']);

        $updated = $this->preferenceService->updatePreferences('default', 1, [
            'discovery_ratio' => 0.45,
            'learn_from_behavior' => false,
            'followed_categories' => [1, 2],
        ]);
        self::assertEquals(0.45, $updated['discovery_ratio']);
        self::assertFalse($updated['learn_from_behavior']);
        self::assertSame([1, 2], $updated['followed_categories']);

        $this->preferenceService->adjustAffinity('default', 1, 'category', 1, 5.0);
        $pdo = $this->em->getConnection()->getPdo();
        $affScore = (float)$pdo->query('SELECT score FROM feed_affinities WHERE user_id = 1 AND target_id = 1')->fetchColumn();
        self::assertEqualsWithDelta(5.0, $affScore, 0.1);

        $this->preferenceService->resetLearning('default', 1);
        $count = (int)$pdo->query('SELECT COUNT(*) FROM feed_affinities WHERE user_id = 1')->fetchColumn();
        self::assertSame(0, $count, 'Affinities must be wiped after reset');
    }

    public function testTelemetryRecordingAndDeduplication(): void
    {
        $this->feedService->ensureTopicFeatures('default');
        $events = [
            ['event_type' => 'impression', 'thread_id' => 1],
            ['event_type' => 'impression', 'thread_id' => 1],
            ['event_type' => 'read', 'thread_id' => 2],
        ];

        $res = $this->telemetryService->recordEvents('default', 1, $events);
        self::assertSame(2, $res['processed'], 'Only 2 unique events per thread/type should be processed');
    }

    public function testHiddenTopicsDoNotReturnWhenEveryCandidateIsHidden(): void
    {
        $this->feedService->ensureTopicFeatures('default');
        for ($threadId = 1; $threadId <= 30; $threadId++) {
            self::assertTrue($this->preferenceService->recordFeedback('default', 1, 'hide', 'thread', $threadId));
        }

        $feed = $this->feedService->getFeed('default', 1, 4, null, 20);

        self::assertSame([], $feed['items']);
        self::assertFalse($feed['has_more']);
    }

    public function testPreferenceRevisionInvalidatesExistingFeedSession(): void
    {
        $feed = $this->feedService->getFeed('default', 1, 4, null, 10);
        $this->preferenceService->updatePreferences('default', 1, ['discovery_ratio' => 0.50]);

        try {
            $this->feedService->getFeed('default', 1, 4, $feed['next_cursor'], 10, $feed['session_id']);
            self::fail('Expected an expired feed session response.');
        } catch (HttpException $e) {
            self::assertSame(409, $e->getStatusCode());
        }
    }

    public function testInaccessibleTopicsAreSkippedWithoutUnderfillingThePage(): void
    {
        $contentAccess = $this->createMock(\App\Application\Contracts\ContentAccessConstraintInterface::class);
        $contentAccess->method('canAccessThread')->willReturnCallback(static fn (int $userId, int $threadId): bool => $threadId % 2 === 0);
        $service = new DiscoveryFeedQueryService(
            $this->em,
            $this->sessionManager,
            new FeedExcerptService(),
            $this->rbac,
            $contentAccess
        );

        $feed = $service->getFeed('default', 1, 4, null, 10);

        self::assertCount(10, $feed['items']);
        foreach ($feed['items'] as $item) {
            self::assertSame(0, $item['thread_id'] % 2);
        }
    }

    public function testFeedbackIsIdempotentTenantScopedAndInvalidatesTheSession(): void
    {
        $feed = $this->feedService->getFeed('default', 1, 4, null, 10);
        $threadId = (int)$feed['items'][0]['thread_id'];
        $before = $this->preferenceService->getPreferences('default', 1);

        self::assertTrue($this->preferenceService->recordFeedback('default', 1, 'not_interested', 'thread', $threadId));
        $afterFirst = $this->preferenceService->getPreferences('default', 1);
        self::assertContains($threadId, $afterFirst['hidden_threads']);
        self::assertSame($before['revision'] + 1, $afterFirst['revision']);

        self::assertTrue($this->preferenceService->recordFeedback('default', 1, 'not_interested', 'thread', $threadId));
        $afterSecond = $this->preferenceService->getPreferences('default', 1);
        self::assertSame($afterFirst['revision'], $afterSecond['revision']);
        self::assertFalse($this->preferenceService->recordFeedback('other-tenant', 1, 'hide', 'thread', $threadId));

        $this->expectException(HttpException::class);
        $this->feedService->getFeed('default', 1, 4, $feed['next_cursor'], 10, $feed['session_id']);
    }

    public function testGuestSessionCannotBeReusedByAnotherBrowserOwner(): void
    {
        $feed = $this->feedService->getFeed('default', 0, 4, null, 10, null, -101);

        $this->expectException(HttpException::class);
        $this->feedService->getFeed('default', 0, 4, $feed['next_cursor'], 10, $feed['session_id'], -202);
    }

    public function testInvalidCursorIsRejected(): void
    {
        try {
            $this->feedService->getFeed('default', 1, 4, 'invalid-cursor', 10);
            self::fail('Expected an invalid cursor response.');
        } catch (HttpException $e) {
            self::assertSame(400, $e->getStatusCode());
        }
    }

    public function testTenantIsolationBetweenDefaultAndCommunity2(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (2, 'community2', 'Community 2', 'active', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (10, 2, 'Community 2 Tech', 'c2-tech', 1, 1, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (101, 2, 10, 1, 'C2 Topic 101', 'c2-topic-101', 'C2 Content 101', 5, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (102, 2, 10, 1, 'C2 Topic 102', 'c2-topic-102', 'C2 Content 102', 8, '{$now}', '{$now}')");

        $defaultFeed = $this->feedService->getFeed('default', 1, 4, null, 40);
        $defaultIds = array_column($defaultFeed['items'], 'thread_id');
        self::assertNotContains(101, $defaultIds);
        self::assertNotContains(102, $defaultIds);

        $c2Feed = $this->feedService->getFeed('community2', 1, 4, null, 10);
        $c2Ids = array_column($c2Feed['items'], 'thread_id');
        self::assertContains(101, $c2Ids);
        self::assertContains(102, $c2Ids);
        foreach ($c2Feed['items'] as $item) {
            self::assertSame(10, $item['category']['id']);
        }

        $spoofedSessionId = (string)$defaultFeed['session_id'];
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, thread_id, is_discovery, reason_code, created_at) VALUES ('{$spoofedSessionId}', 999, 101, 0, 'spoofed', '{$now}')");
        $defaultFeedAgain = $this->feedService->getFeed('default', 1, 4, null, 40, $spoofedSessionId);
        $defaultIdsAgain = array_column($defaultFeedAgain['items'], 'thread_id');
        self::assertNotContains(101, $defaultIdsAgain);
    }

    public function testPreExistingThread441With127TenantLabelDoesNotConflictOrLeak(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $c2Check = $pdo->query("SELECT id FROM tenants WHERE slug = 'community2'")->fetchColumn();
        if (!$c2Check) {
            $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (2, 'community2', 'Community 2', 'active', '{$now}', '{$now}')");
            $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (10, 2, 'Community 2 Tech', 'c2-tech', 1, 1, '{$now}', '{$now}')");
        }

        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (441, 2, 10, 1, 'C2 Thread 441', 'c2-thread-441', 'Content 441', 15, '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO feed_topic_features (
            thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
            reply_count, view_count, like_count, random_key, is_pinned, is_locked,
            content_version, thread_created_at, updated_at
        ) VALUES (441, '127', 10, 1, 'Stale 127 Title', 'stale-127-title', 'Stale Excerpt', 0, 15, 7, 7777, 0, 0, 3, '{$now}', '{$now}')");

        $defaultFeed = $this->feedService->getFeed('default', 1, 4, null, 40);
        $defaultIds = array_column($defaultFeed['items'], 'thread_id');
        self::assertNotContains(441, $defaultIds);

        $c2Feed = $this->feedService->getFeed('community2', 1, 4, null, 10);
        $c2Ids = array_column($c2Feed['items'], 'thread_id');
        self::assertContains(441, $c2Ids);

        $stmt = $pdo->prepare('SELECT tenant_id, random_key, like_count, content_version, title FROM feed_topic_features WHERE thread_id = 441');
        $stmt->execute();
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        self::assertSame('community2', $row['tenant_id']);
        self::assertSame(7777, (int)$row['random_key']);
        self::assertSame(7, (int)$row['like_count']);
        self::assertSame(3, (int)$row['content_version']);
        self::assertSame('C2 Thread 441', $row['title']);
    }

    public function testRepeatedProcessingLeavesSingleRecordAndPreservesProtectedFields(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $this->feedService->ensureTopicFeatures('default');

        $pdo->exec('UPDATE feed_topic_features SET random_key = 8888, like_count = 25, content_version = 4 WHERE thread_id = 1');

        $this->feedService->ensureTopicFeatures('default');
        $this->feedService->ensureTopicFeatures('default');

        $count = (int)$pdo->query('SELECT COUNT(*) FROM feed_topic_features WHERE thread_id = 1')->fetchColumn();
        self::assertSame(1, $count);

        $stmt = $pdo->query('SELECT random_key, like_count, content_version FROM feed_topic_features WHERE thread_id = 1');
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        self::assertSame(8888, (int)$row['random_key']);
        self::assertSame(25, (int)$row['like_count']);
        self::assertSame(4, (int)$row['content_version']);
    }

    public function testUnknownTenantReturnsEmptyFeedAndPurgesStaleCache(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO feed_topic_features (
            thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
            reply_count, view_count, like_count, random_key, is_pinned, is_locked,
            content_version, thread_created_at, updated_at
        ) VALUES (999, 'unknown_tenant', 1, 1, 'Unknown Stray', 'unknown-stray', 'Excerpt', 0, 1, 0, 1234, 0, 0, 1, '{$now}', '{$now}')");

        $feed = $this->feedService->getFeed('unknown_tenant', 1, 4, null, 10);
        self::assertSame([], $feed['items']);
        self::assertFalse($feed['has_more']);

        $count = (int)$pdo->query("SELECT COUNT(*) FROM feed_topic_features WHERE tenant_id = 'unknown_tenant'")->fetchColumn();
        self::assertSame(0, $count);
    }

    public function testEmptyActiveTenantPurgesCache(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (3, 'empty_tenant', 'Empty Tenant', 'active', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO feed_topic_features (
            thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
            reply_count, view_count, like_count, random_key, is_pinned, is_locked,
            content_version, thread_created_at, updated_at
        ) VALUES (888, 'empty_tenant', 1, 1, 'Empty Stray', 'empty-stray', 'Excerpt', 0, 1, 0, 1234, 0, 0, 1, '{$now}', '{$now}')");

        $this->feedService->ensureTopicFeatures('empty_tenant');

        $count = (int)$pdo->query("SELECT COUNT(*) FROM feed_topic_features WHERE tenant_id = 'empty_tenant'")->fetchColumn();
        self::assertSame(0, $count);
    }

    public function testDeletedTopicsAndInactiveCategoriesAreFiltered(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $pdo->exec("UPDATE threads SET deleted_at = '{$now}' WHERE id = 1");
        $pdo->exec('UPDATE categories SET is_active = 0 WHERE id = 2');

        $feed = $this->feedService->getFeed('default', 1, 4, null, 40);
        $ids = array_column($feed['items'], 'thread_id');

        self::assertNotContains(1, $ids);
        foreach ($feed['items'] as $item) {
            self::assertNotSame(2, $item['category']['id']);
        }
    }

    public function testMixedContentFeedWithCollidingNumericIdsAndBlogHydration(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        (new \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration())->up($pdo);

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (1, 'default', 1, 1, 1, 1, 'first-blog', 'published', 4, 'open', 50, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (1, 1, 1, 1, 'First Blog Post', 'Excerpt of first blog', 'Full content 1', 'approved', '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (2, 'default', 1, 2, 2, 2, 'second-blog', 'published', 6, 'open', 75, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (2, 2, 1, 1, 'Second Blog Post', 'Excerpt of second blog', 'Full content 2', 'approved', '{$now}', '{$now}')");

        $sessionId = 'sess_mixed_test_123';
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $pdo->exec("INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, source, sort, expires_at, created_at) VALUES ('{$sessionId}', 'default', 1, 12345, 1, 1, 'all', 'for_you', '{$expires}', '{$now}')");

        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 1, 'thread', 1, 1, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 2, 'blog', 1, 0, 1, 'explore', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 3, 'blog', 2, 0, 1, 'popular', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 4, 'thread', 2, 2, 0, 'recommended', '{$now}')");

        $this->feedService->setForcedBlogActive(true);

        $feed = $this->feedService->getFeed('default', 1, 4, null, 4, $sessionId);

        self::assertCount(4, $feed['items']);

        self::assertSame('thread', $feed['items'][0]['content_type']);
        self::assertSame(1, $feed['items'][0]['thread_id']);

        self::assertSame('blog', $feed['items'][1]['content_type']);
        self::assertSame(1, $feed['items'][1]['content_id']);
        self::assertSame('First Blog Post', $feed['items'][1]['title']);

        self::assertSame('blog', $feed['items'][2]['content_type']);
        self::assertSame(2, $feed['items'][2]['content_id']);
        self::assertSame('Second Blog Post', $feed['items'][2]['title']);

        self::assertSame('thread', $feed['items'][3]['content_type']);
        self::assertSame(2, $feed['items'][3]['thread_id']);
    }

    public function testBlogAvailabilityFiltersOutDeletedFutureAndDraftPosts(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $future = date('Y-m-d H:i:s', time() + 86400);

        try {
            $pdo->query('SELECT 1 FROM blog_posts LIMIT 1');
        } catch (\Throwable) {
            (new \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration())->up($pdo);
        }

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at, deleted_at) VALUES (10, 'default', 1, 10, 10, 10, 'deleted-blog', 'published', 2, 'open', 10, '{$now}', '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (10, 10, 1, 1, 'Deleted Blog', 'Excerpt', 'Content', 'approved', '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (11, 'default', 1, 11, 11, 11, 'future-blog', 'published', 2, 'open', 10, '{$now}', '{$now}', '{$future}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (11, 11, 1, 1, 'Future Blog', 'Excerpt', 'Content', 'approved', '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (12, 'default', 1, 12, 12, 12, 'draft-blog', 'draft', 2, 'open', 10, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (12, 12, 1, 1, 'Draft Blog', 'Excerpt', 'Content', 'draft', '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (13, 'default', 1, 13, 13, 13, 'valid-blog', 'published', 2, 'open', 10, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (13, 13, 1, 1, 'Valid Blog', 'Excerpt', 'Content', 'approved', '{$now}', '{$now}')");

        $sessionId = 'sess_filter_test_456';
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $pdo->exec("INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, source, sort, expires_at, created_at) VALUES ('{$sessionId}', 'default', 1, 54321, 1, 1, 'blog', 'for_you', '{$expires}', '{$now}')");

        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 1, 'blog', 10, 0, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 2, 'blog', 11, 0, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 3, 'blog', 12, 0, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 4, 'blog', 13, 0, 0, 'relevant', '{$now}')");

        $this->feedService->setForcedBlogActive(true);

        $feed = $this->feedService->getFeed('default', 1, 4, null, 10, $sessionId, null, 'blog');

        self::assertCount(1, $feed['items']);
        self::assertSame(13, $feed['items'][0]['content_id']);
        self::assertSame('Valid Blog', $feed['items'][0]['title']);
    }

    public function testPublishedBlogWithNewDraftRevisionServesApprovedRevision(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        try {
            $pdo->query('SELECT 1 FROM blog_posts LIMIT 1');
        } catch (\Throwable) {
            (new \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration())->up($pdo);
        }

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (30, 'default', 1, 31, 30, 30, 'revision-test-blog', 'published', 5, 'open', 100, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (30, 30, 1, 1, 'Approved Published Title', 'Approved Excerpt', 'Approved Content', 'approved', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (31, 30, 2, 1, 'Unapproved Draft Title', 'Draft Excerpt', 'Draft Content', 'draft', '{$now}', '{$now}')");

        $sessionId = 'sess_revision_test_30';
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $pdo->exec("INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, source, sort, expires_at, created_at) VALUES ('{$sessionId}', 'default', 1, 77777, 1, 1, 'blog', 'for_you', '{$expires}', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 1, 'blog', 30, 0, 0, 'relevant', '{$now}')");

        $this->feedService->setForcedBlogActive(true);

        $feed = $this->feedService->getFeed('default', 1, 4, null, 10, $sessionId, null, 'blog');

        self::assertCount(1, $feed['items']);
        self::assertSame(30, $feed['items'][0]['content_id']);
        self::assertSame('Approved Published Title', $feed['items'][0]['title']);
        self::assertSame('Approved Excerpt', $feed['items'][0]['safe_excerpt']);
    }

    public function testDisabledBlogPluginDropsBlogItemsGracefully(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        try {
            $pdo->query('SELECT 1 FROM blog_posts LIMIT 1');
        } catch (\Throwable) {
            (new \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration())->up($pdo);
        }

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (20, 'default', 1, 20, 20, 20, 'active-blog', 'published', 3, 'open', 10, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (20, 20, 1, 1, 'Active Blog', 'Excerpt', 'Content', 'approved', '{$now}', '{$now}')");

        $sessionId = 'sess_disabled_blog_789';
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $pdo->exec("INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, source, sort, expires_at, created_at) VALUES ('{$sessionId}', 'default', 1, 9999, 1, 1, 'all', 'for_you', '{$expires}', '{$now}')");

        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 1, 'thread', 3, 3, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 2, 'blog', 20, 0, 1, 'explore', '{$now}')");

        $this->feedService->setForcedBlogActive(false);

        $feed = $this->feedService->getFeed('default', 1, 4, null, 10, $sessionId);

        self::assertSame('thread', $feed['items'][0]['content_type']);
        self::assertSame(3, $feed['items'][0]['thread_id']);
        $blogItems = array_filter($feed['items'], static fn (array $item): bool => ($item['content_type'] ?? '') === 'blog');
        self::assertEmpty($blogItems);
    }

    public function testDefaultTenantResolvesThreadsWithTenantIdOneOrNull(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (501, 1, 1, 1, 'Tenant One Topic', 'tenant-one-topic', 'Content 1', 10, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (502, NULL, 1, 1, 'Null Tenant Topic', 'null-tenant-topic', 'Content 2', 12, '{$now}', '{$now}')");

        $this->feedService->ensureTopicFeatures('default');

        $features = $pdo->query('SELECT thread_id FROM feed_topic_features WHERE thread_id IN (501, 502)')->fetchAll(\PDO::FETCH_COLUMN);
        self::assertContains(501, $features);
        self::assertContains(502, $features);

        $sessionId = 'sess_tenant_default_check';
        $expires = date('Y-m-d H:i:s', time() + 3600);
        $pdo->exec("INSERT INTO feed_sessions (session_id, tenant_id, user_id, seed, algorithm_version, preference_version, source, sort, expires_at, created_at) VALUES ('{$sessionId}', 'default', 1, 1111, 1, 1, 'all', 'for_you', '{$expires}', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 1, 'thread', 501, 501, 0, 'relevant', '{$now}')");
        $pdo->exec("INSERT INTO feed_session_items (session_id, rank_position, content_type, content_id, thread_id, is_discovery, reason_code, created_at) VALUES ('{$sessionId}', 2, 'thread', 502, 502, 0, 'relevant', '{$now}')");

        $feed = $this->feedService->getFeed('default', 1, 4, null, 10, $sessionId);
        $ids = array_column($feed['items'], 'thread_id');

        self::assertContains(501, $ids);
        self::assertContains(502, $ids);
    }
}
