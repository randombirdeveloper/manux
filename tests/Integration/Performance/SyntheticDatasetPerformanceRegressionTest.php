<?php

declare(strict_types=1);

namespace Tests\Integration\Performance;

use PDO;
use PHPUnit\Framework\TestCase;

final class SyntheticDatasetPerformanceRegressionTest extends TestCase
{
    private string $tempDb;
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->tempDb = sys_get_temp_dir() . '/perf_' . uniqid('', true) . '.sqlite';
        $this->pdo = new PDO('sqlite:' . $this->tempDb);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec('PRAGMA synchronous = OFF');
        $this->pdo->exec('PRAGMA journal_mode = MEMORY');

        $this->pdo->exec('CREATE TABLE threads (
            id INTEGER PRIMARY KEY,
            category_id INTEGER,
            title TEXT,
            is_pinned INTEGER DEFAULT 0,
            created_at TEXT
        )');
        $this->pdo->exec('CREATE INDEX idx_threads_cat_created ON threads (category_id, is_pinned, created_at)');

        $this->pdo->exec('CREATE TABLE posts (
            id INTEGER PRIMARY KEY,
            thread_id INTEGER,
            content TEXT,
            created_at TEXT
        )');
        $this->pdo->exec('CREATE INDEX idx_posts_thread_created ON posts (thread_id, created_at)');

        $this->pdo->beginTransaction();
        $stmtThread = $this->pdo->prepare('INSERT INTO threads (category_id, title, is_pinned, created_at) VALUES (?, ?, ?, ?)');
        $stmtPost = $this->pdo->prepare('INSERT INTO posts (thread_id, content, created_at) VALUES (?, ?, ?)');

        $now = date('Y-m-d H:i:s');
        for ($i = 1; $i <= 1000; $i++) {
            $catId = ($i % 10) + 1;
            $pinned = ($i % 50 === 0) ? 1 : 0;
            $stmtThread->execute([$catId, "Thread Title Number {$i}", $pinned, $now]);
            $threadId = $i;
            for ($p = 1; $p <= 10; $p++) {
                $stmtPost->execute([$threadId, "Sample response body {$p} for thread {$threadId}", $now]);
            }
        }
        $this->pdo->commit();
    }

    protected function tearDown(): void
    {
        unset($this->pdo);
        if (file_exists($this->tempDb)) {
            @unlink($this->tempDb);
        }
    }

    public function testHomepageThreadListingPerformanceUnder50ms(): void
    {
        $times = [];
        $stmt = $this->pdo->prepare('SELECT id, category_id, title, is_pinned, created_at FROM threads ORDER BY is_pinned DESC, created_at DESC LIMIT 20');

        for ($i = 0; $i < 30; $i++) {
            $start = microtime(true);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $elapsedMs = (microtime(true) - $start) * 1000.0;
            $times[] = $elapsedMs;
            self::assertCount(20, $rows);
        }

        sort($times);
        $p95Index = (int)ceil(0.95 * count($times)) - 1;
        $p95 = $times[$p95Index];

        self::assertLessThan(50.0, $p95, "Homepage listing p95 exceeded 50ms (got {$p95}ms)");
    }

    public function testThreadViewPostPaginationPerformanceUnder30ms(): void
    {
        $times = [];
        $stmt = $this->pdo->prepare('SELECT id, thread_id, content, created_at FROM posts WHERE thread_id = :thread_id ORDER BY created_at ASC LIMIT 10');

        for ($i = 0; $i < 30; $i++) {
            $threadId = ($i % 100) + 1;
            $start = microtime(true);
            $stmt->execute(['thread_id' => $threadId]);
            $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $elapsedMs = (microtime(true) - $start) * 1000.0;
            $times[] = $elapsedMs;
            self::assertNotEmpty($posts);
        }

        sort($times);
        $p95Index = (int)ceil(0.95 * count($times)) - 1;
        $p95 = $times[$p95Index];

        self::assertLessThan(30.0, $p95, "Thread post view p95 exceeded 30ms (got {$p95}ms)");
    }

    public function testSearchFilterQueryPerformanceUnder100ms(): void
    {
        $times = [];
        $stmt = $this->pdo->prepare('SELECT id, title FROM threads WHERE title LIKE :query LIMIT 20');

        for ($i = 0; $i < 30; $i++) {
            $start = microtime(true);
            $stmt->execute(['query' => '%Number 4%']);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $elapsedMs = (microtime(true) - $start) * 1000.0;
            $times[] = $elapsedMs;
            self::assertNotEmpty($results);
        }

        sort($times);
        $p95Index = (int)ceil(0.95 * count($times)) - 1;
        $p95 = $times[$p95Index];

        self::assertLessThan(100.0, $p95, "Search query p95 exceeded 100ms (got {$p95}ms)");
    }

    public function testNewPostWritePerformanceUnder80ms(): void
    {
        $times = [];
        $stmt = $this->pdo->prepare('INSERT INTO posts (thread_id, content, created_at) VALUES (?, ?, ?)');

        for ($i = 0; $i < 30; $i++) {
            $start = microtime(true);
            $stmt->execute([1, "Realtime post write payload {$i}", date('Y-m-d H:i:s')]);
            $elapsedMs = (microtime(true) - $start) * 1000.0;
            $times[] = $elapsedMs;
        }

        sort($times);
        $p95Index = (int)ceil(0.95 * count($times)) - 1;
        $p95 = $times[$p95Index];

        self::assertLessThan(80.0, $p95, "Write post p95 exceeded 80ms (got {$p95}ms)");
    }
}
