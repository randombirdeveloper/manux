<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Domain\Enums\ThreadSortMode;
use App\Services\DiscussionQueryService;
use PDO;
use PHPUnit\Framework\TestCase;

final class DiscussionQueryPerformanceIndexesTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE threads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INTEGER,
            user_id INTEGER,
            title TEXT,
            slug TEXT UNIQUE,
            is_locked INTEGER DEFAULT 0,
            is_pinned INTEGER DEFAULT 0,
            is_private INTEGER DEFAULT 0,
            views INTEGER DEFAULT 0,
            created_at TEXT,
            updated_at TEXT,
            deleted_at TEXT
        )');

        $this->pdo->exec('CREATE TABLE posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER,
            user_id INTEGER,
            content TEXT,
            is_solution INTEGER DEFAULT 0,
            created_at TEXT,
            updated_at TEXT,
            deleted_at TEXT
        )');

        $this->pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES
            (1, 10, 1, 'Thread 1', 't-1', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
            (2, 10, 2, 'Thread 2', 't-2', '2026-10-01 11:00:00', '2026-10-01 11:00:00')");

        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES
            (1, 1, 1, 'Op 1', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
            (2, 1, 2, 'Reply 1-1', '2026-10-01 10:05:00', '2026-10-01 10:05:00'),
            (3, 1, 3, 'Reply 1-2', '2026-10-01 10:10:00', '2026-10-01 10:10:00'),
            (4, 2, 2, 'Op 2', '2026-10-01 11:00:00', '2026-10-01 11:00:00')");
    }

    public function testMigrationsApplyIndexesAndReplyCount(): void
    {
        $migration174 = \App\Core\FileLoader::load('database/migrations/174_add_critical_performance_indexes.php');
        $migration174->up($this->pdo);

        $indexesThreads = $this->pdo->query('PRAGMA index_list("threads")')->fetchAll(PDO::FETCH_ASSOC);
        $indexNames = array_column($indexesThreads, 'name');
        $this->assertContains('idx_threads_category_deleted_created', $indexNames);
        $this->assertContains('idx_threads_user_created', $indexNames);

        $indexesPosts = $this->pdo->query('PRAGMA index_list("posts")')->fetchAll(PDO::FETCH_ASSOC);
        $postIndexNames = array_column($indexesPosts, 'name');
        $this->assertContains('idx_posts_thread_deleted_created', $postIndexNames);
        $this->assertContains('idx_posts_user_created', $postIndexNames);

        $migration175 = \App\Core\FileLoader::load('database/migrations/175_add_reply_count_to_threads_table.php');
        $migration175->up($this->pdo);

        $stmt = $this->pdo->query('SELECT id, reply_count FROM threads ORDER BY id ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertSame(2, (int)$rows[0]['reply_count']);
        $this->assertSame(0, (int)$rows[1]['reply_count']);
    }

    public function testSortingByRepliesUsesIndexedReplyCount(): void
    {
        $migration174 = \App\Core\FileLoader::load('database/migrations/174_add_critical_performance_indexes.php');
        $migration174->up($this->pdo);

        $migration175 = \App\Core\FileLoader::load('database/migrations/175_add_reply_count_to_threads_table.php');
        $migration175->up($this->pdo);

        $connection = new \App\Database\Connection($this->pdo);
        $em = new \App\Database\EntityManager($connection);

        $service = new DiscussionQueryService($em);
        $result = $service->query(['sort' => 'replies'], null, 0, true, 10);

        $this->assertCount(2, $result->threads);
        $this->assertSame(1, (int)$result->threads[0]->id);
        $this->assertSame(2, (int)$result->threads[1]->id);
    }
}
