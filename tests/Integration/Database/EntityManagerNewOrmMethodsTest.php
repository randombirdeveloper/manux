<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;
use PDO;
use PHPUnit\Framework\TestCase;

final class EntityManagerNewOrmMethodsTest extends TestCase
{
    private EntityManager $em;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            email TEXT NOT NULL,
            password_hash TEXT NOT NULL,
            role_id INTEGER NOT NULL DEFAULT 1,
            reputation INTEGER NOT NULL DEFAULT 0,
            deleted_at TEXT NULL,
            created_at TEXT NOT NULL
        )');

        $this->pdo->exec('CREATE TABLE posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            content TEXT NOT NULL,
            created_at TEXT NOT NULL,
            deleted_at TEXT NULL
        )');

        $this->pdo->exec('CREATE TABLE thread_prefix_categories (
            prefix_id INTEGER NOT NULL,
            category_id INTEGER NOT NULL,
            PRIMARY KEY (prefix_id, category_id)
        )');

        $this->pdo->exec('CREATE TABLE forum_overview_settings (
            tenant_key TEXT PRIMARY KEY,
            config_json TEXT NOT NULL,
            schema_version INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )');

        $this->em = new EntityManager(new Connection($this->pdo));
    }

    public function testCountGroupedBy(): void
    {
        $this->pdo->exec("INSERT INTO posts (thread_id, user_id, content, created_at) VALUES (1, 10, 'P1', '2026-09-01')");
        $this->pdo->exec("INSERT INTO posts (thread_id, user_id, content, created_at) VALUES (1, 11, 'P2', '2026-09-01')");
        $this->pdo->exec("INSERT INTO posts (thread_id, user_id, content, created_at) VALUES (2, 10, 'P3', '2026-09-01')");

        $counts = $this->em->countGroupedBy(Post::class, 'thread_id', ['thread_id' => [1, 2]]);

        self::assertSame(2, $counts[1] ?? 0);
        self::assertSame(1, $counts[2] ?? 0);
    }

    public function testPluck(): void
    {
        $this->pdo->exec("INSERT INTO users (username, email, password_hash, created_at) VALUES ('alice', 'alice@test.com', 'h', '2026-09-01')");
        $this->pdo->exec("INSERT INTO users (username, email, password_hash, created_at) VALUES ('bob', 'bob@test.com', 'h', '2026-09-01')");

        $usernames = $this->em->pluck(User::class, 'username', [], ['username' => 'ASC']);
        self::assertSame(['alice', 'bob'], $usernames);
    }

    public function testIncrementAndDecrement(): void
    {
        $this->pdo->exec("INSERT INTO users (id, username, email, password_hash, reputation, created_at) VALUES (1, 'alice', 'alice@test.com', 'h', 10, '2026-09-01')");

        $updated = $this->em->increment(User::class, 'reputation', 5, ['id' => 1]);
        self::assertSame(1, $updated);

        $user = $this->em->find(User::class, 1);
        self::assertInstanceOf(User::class, $user);
        self::assertSame(15, (int)$user->reputation);

        $decremented = $this->em->decrement(User::class, 'reputation', 3, ['id' => 1, 'reputation' => ['>=', 3]]);
        self::assertSame(1, $decremented);

        $this->em->clearIdentityMap();
        $userAfter = $this->em->find(User::class, 1);
        self::assertInstanceOf(User::class, $userAfter);
        self::assertSame(12, (int)$userAfter->reputation);
    }

    public function testPivotTableMethods(): void
    {
        $this->em->syncPivot('thread_prefix_categories', 'prefix_id', 5, 'category_id', [10, 20, 30]);

        $catIds = array_map('intval', $this->em->getPivotColumn('thread_prefix_categories', 'prefix_id', 5, 'category_id'));
        sort($catIds);
        self::assertSame([10, 20, 30], $catIds);

        $this->em->syncPivot('thread_prefix_categories', 'prefix_id', 5, 'category_id', [20, 40]);
        $updatedCatIds = array_map('intval', $this->em->getPivotColumn('thread_prefix_categories', 'prefix_id', 5, 'category_id'));
        sort($updatedCatIds);
        self::assertSame([20, 40], $updatedCatIds);

        $deleted = $this->em->deletePivot('thread_prefix_categories', 'prefix_id', 5);
        self::assertSame(2, $deleted);
        self::assertSame([], $this->em->getPivotColumn('thread_prefix_categories', 'prefix_id', 5, 'category_id'));
    }

    public function testTableOperations(): void
    {
        $now = '2026-09-11 12:00:00';
        $this->em->tableUpsert('forum_overview_settings', [
            'tenant_key' => 'tenant_default',
            'config_json' => '{"foo":"bar"}',
            'schema_version' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['tenant_key']);

        $row = $this->em->tableFindOne('forum_overview_settings', ['tenant_key' => 'tenant_default']);
        self::assertNotNull($row);
        self::assertSame('{"foo":"bar"}', $row['config_json']);

        $this->em->tableUpsert('forum_overview_settings', [
            'tenant_key' => 'tenant_default',
            'config_json' => '{"foo":"baz"}',
            'schema_version' => 2,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['tenant_key']);

        $updatedRow = $this->em->tableFindOne('forum_overview_settings', ['tenant_key' => 'tenant_default']);
        self::assertNotNull($updatedRow);
        self::assertSame('{"foo":"baz"}', $updatedRow['config_json']);
        self::assertSame(2, (int)$updatedRow['schema_version']);

        $deleted = $this->em->tableDelete('forum_overview_settings', ['tenant_key' => 'tenant_default']);
        self::assertSame(1, $deleted);
        self::assertNull($this->em->tableFindOne('forum_overview_settings', ['tenant_key' => 'tenant_default']));
    }
}
