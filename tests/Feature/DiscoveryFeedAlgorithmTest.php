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
use PHPUnit\Framework\TestCase;

class DiscoveryFeedAlgorithmTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DiscoveryFeedQueryService $feedService;
    private FeedPreferenceService $preferenceService;
    private FeedTelemetryService $telemetryService;
    private FeedSessionManager $sessionManager;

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
        
        $rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $rbac->method('roleHasPermission')->willReturnCallback(function (int $roleId, string $perm) {
            return $perm === 'feed.discover.view' && in_array($roleId, [1, 4], true);
        });

        $this->feedService = new DiscoveryFeedQueryService($this->em, $this->sessionManager, new FeedExcerptService(), $rbac);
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
        $events = [
            ['event_type' => 'impression', 'thread_id' => 1],
            ['event_type' => 'impression', 'thread_id' => 1], 
            ['event_type' => 'read', 'thread_id' => 2],
        ];

        $res = $this->telemetryService->recordEvents('default', 1, $events);
        self::assertSame(2, $res['processed'], 'Only 2 unique events per thread/type should be processed');
    }
}
