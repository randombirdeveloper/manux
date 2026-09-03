<?php

declare(strict_types=1);

namespace Tests\Performance;

use PDO;
use PHPUnit\Framework\TestCase;

final class FixtureBenchmarkTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, category_id INTEGER, title TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE INDEX idx_threads_cat ON threads (category_id, created_at)');
        $this->pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, thread_id INTEGER, content TEXT, created_at TEXT)');
        $this->pdo->exec('CREATE INDEX idx_posts_thread ON posts (thread_id, created_at)');

        $this->pdo->beginTransaction();
        $stmtThread = $this->pdo->prepare('INSERT INTO threads (id, category_id, title, created_at) VALUES (?, ?, ?, ?)');
        $stmtPost = $this->pdo->prepare('INSERT INTO posts (id, thread_id, content, created_at) VALUES (?, ?, ?, ?)');

        $now = '2026-09-01 12:00:00';
        for ($i = 1; $i <= 500; $i++) {
            $stmtThread->execute([$i, ($i % 5) + 1, "Benchmark Topic {$i}", $now]);
            for ($p = 1; $p <= 4; $p++) {
                $postId = ($i - 1) * 4 + $p;
                $stmtPost->execute([$postId, $i, "Benchmark Post Body {$p}", $now]);
            }
        }
        $this->pdo->commit();
    }

    public function testThreadListP95LatencyIsUnderThreshold(): void
    {
        $durations = [];
        for ($i = 0; $i < 30; $i++) {
            $start = microtime(true);
            $stmt = $this->pdo->query('SELECT * FROM threads WHERE category_id = 1 ORDER BY created_at DESC LIMIT 20');
            $stmt->fetchAll(PDO::FETCH_ASSOC);
            $durations[] = (microtime(true) - $start) * 1000;
        }

        sort($durations);
        $p95Index = (int)ceil(0.95 * count($durations)) - 1;
        $p95 = $durations[$p95Index];

        self::assertLessThan(50.0, $p95);
    }

    public function testBaselineManifestMatchesStructure(): void
    {
        $manifestPath = dirname(__DIR__, 2) . '/docs/performance/baseline-manifest.json';
        self::assertFileExists($manifestPath);

        $content = (string)file_get_contents($manifestPath);
        $manifest = json_decode($content, true);

        self::assertIsArray($manifest);
        self::assertArrayHasKey('version', $manifest);
        self::assertArrayHasKey('thresholds', $manifest);
        self::assertArrayHasKey('benchmarks', $manifest);
        self::assertLessThanOrEqual(50, (int)$manifest['thresholds']['home_p95_ms']);
        self::assertLessThanOrEqual(30, (int)$manifest['thresholds']['thread_p95_ms']);
    }
}
