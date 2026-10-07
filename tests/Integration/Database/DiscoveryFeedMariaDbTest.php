<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Discovery\Application\Service\FeedExcerptService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedSessionManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class DiscoveryFeedMariaDbTest extends TestCase
{
    private ?Connection $connection = null;
    private ?EntityManager $em = null;

    protected function setUp(): void
    {
        $this->connection = $this->connection();
        $pdo = $this->connection->getPdo();
        $this->purge($pdo);

        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);
    }

    protected function tearDown(): void
    {
        if ($this->connection !== null) {
            $this->purge($this->connection->getPdo());
        }
    }

    public function testAtomicUpsertAndTenantIsolationOnMariaDb(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 4, 'name' => 'member', 'slug' => 'member', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'mariadb_user', 'email' => 'maria@example.com', 'password_hash' => 'hash', 'role_id' => 4, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (1, 'default', 'Default Community', 1, '{$now}', '{$now}') ON DUPLICATE KEY UPDATE updated_at = '{$now}'");
        $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (2, 'community2', 'Community 2', 1, '{$now}', '{$now}') ON DUPLICATE KEY UPDATE updated_at = '{$now}'");

        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (1, 1, 'Default Tech', 'def-tech', 1, 1, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (2, 2, 'C2 Tech', 'c2-tech', 2, 1, '{$now}', '{$now}')");

        for ($i = 1; $i <= 5; $i++) {
            $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES ({$i}, 1, 1, 1, 'Default Topic {$i}', 'def-topic-{$i}', 'Content {$i}', 10, '{$now}', '{$now}')");
        }

        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (441, 2, 2, 1, 'C2 Thread 441', 'c2-thread-441', 'MariaDB Content 441', 20, '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO feed_topic_features (
            thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
            reply_count, view_count, like_count, random_key, is_pinned, is_locked,
            content_version, thread_created_at, updated_at
        ) VALUES (441, '127', 2, 1, 'Stale 127 Title', 'stale-127', 'Excerpt', 0, 20, 15, 9999, 0, 0, 5, '{$now}', '{$now}')");

        $preferenceService = new FeedPreferenceService($this->em);
        $sessionManager = new FeedSessionManager($this->em, null, $preferenceService);
        $rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $rbac->method('roleHasPermission')->willReturn(true);
        $feedService = new DiscoveryFeedQueryService($this->em, $sessionManager, new FeedExcerptService(), $rbac);

        $defaultFeed = $feedService->getFeed('default', 1, 4, null, 20);
        $defaultIds = array_column($defaultFeed['items'], 'thread_id');
        self::assertNotContains(441, $defaultIds);
        self::assertCount(5, $defaultFeed['items']);

        $c2Feed = $feedService->getFeed('community2', 1, 4, null, 20);
        $c2Ids = array_column($c2Feed['items'], 'thread_id');
        self::assertContains(441, $c2Ids);

        $stmt = $pdo->prepare('SELECT tenant_id, random_key, like_count, content_version, title FROM feed_topic_features WHERE thread_id = 441');
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        self::assertSame('community2', $row['tenant_id']);
        self::assertSame(9999, (int)$row['random_key']);
        self::assertSame(15, (int)$row['like_count']);
        self::assertSame(5, (int)$row['content_version']);
        self::assertSame('C2 Thread 441', $row['title']);

        $feedService->ensureTopicFeatures('community2');
        $feedService->ensureTopicFeatures('community2');

        $count = (int)$pdo->query('SELECT COUNT(*) FROM feed_topic_features WHERE thread_id = 441')->fetchColumn();
        self::assertSame(1, $count);
    }

    private ?string $testDbName = null;

    private function connection(): Connection
    {
        $dsn = (string)($_ENV['TEST_MARIADB_DSN'] ?? getenv('TEST_MARIADB_DSN') ?: '');
        if ($dsn !== '') {
            return new Connection(new PDO(
                $dsn,
                (string)($_ENV['TEST_MARIADB_USERNAME'] ?? getenv('TEST_MARIADB_USERNAME') ?: ''),
                (string)($_ENV['TEST_MARIADB_PASSWORD'] ?? getenv('TEST_MARIADB_PASSWORD') ?: ''),
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            ));
        }

        $host = (string)($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1');
        $port = (string)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '3306');
        $user = (string)($_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user');
        $pass = (string)($_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret');
        $driver = (string)($_ENV['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mariadb');

        if (!in_array($driver, ['mariadb', 'mysql'], true)) {
            self::markTestSkipped('tests.mariadb.dsn_missing');
        }

        try {
            $this->testDbName = 'manux_test_feed_' . bin2hex(random_bytes(4));
            $serverPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$this->testDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            return new Connection(new PDO(
                "mysql:host={$host};port={$port};dbname={$this->testDbName};charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 2,
                ]
            ));
        } catch (\Throwable $e) {
            self::markTestSkipped('MariaDB connection unavailable: ' . $e->getMessage());
        }
    }

    private function purge(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if (preg_match('/^[A-Za-z0-9_]+$/', (string)$table) === 1) {
                $pdo->exec('DROP TABLE `' . $table . '`');
            }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
