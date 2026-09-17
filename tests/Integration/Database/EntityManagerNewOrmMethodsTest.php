<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use PDO;
use PHPUnit\Framework\TestCase;

final class EntityManagerNewOrmMethodsTest extends TestCase
{
    private EntityManager $em;
    private PDO $pdo;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->pdo = $connection->getPdo();
        (new CreateForumOverviewSettingsTable())->up($this->pdo);

        $this->em = new EntityManager($connection);
    }

    public function testCountGroupedBy(): void
    {
        $now = '2026-09-01 12:00:00';
        $this->em->tableUpsert('posts', ['thread_id' => 1, 'user_id' => 10, 'content' => 'P1', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('posts', ['thread_id' => 1, 'user_id' => 11, 'content' => 'P2', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('posts', ['thread_id' => 2, 'user_id' => 10, 'content' => 'P3', 'created_at' => $now, 'updated_at' => $now], ['id']);

        $counts = $this->em->countGroupedBy(Post::class, 'thread_id', ['thread_id' => [1, 2]]);

        self::assertSame(2, $counts[1] ?? 0);
        self::assertSame(1, $counts[2] ?? 0);
    }

    public function testPluck(): void
    {
        $now = '2026-09-01 12:00:00';
        $this->em->tableUpsert('users', ['username' => 'alice', 'email' => 'alice@test.com', 'password_hash' => 'h', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['username' => 'bob', 'email' => 'bob@test.com', 'password_hash' => 'h', 'created_at' => $now, 'updated_at' => $now], ['id']);

        $usernames = $this->em->pluck(User::class, 'username', [], ['username' => 'ASC']);
        self::assertSame(['alice', 'bob'], $usernames);
    }

    public function testIncrementAndDecrement(): void
    {
        $now = '2026-09-01 12:00:00';
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'alice', 'email' => 'alice@test.com', 'password_hash' => 'h', 'reputation' => 10, 'created_at' => $now, 'updated_at' => $now], ['id']);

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
