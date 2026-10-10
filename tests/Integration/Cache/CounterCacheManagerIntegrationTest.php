<?php

declare(strict_types=1);

namespace Tests\Integration\Cache;

use App\Cache\CounterCacheManager;
use App\Database\Connection;
use PDO;
use PHPUnit\Framework\TestCase;

class CounterCacheManagerIntegrationTest extends TestCase
{
    private CounterCacheManager $manager;

    protected function setUp(): void
    {
        $this->manager = new CounterCacheManager();
    }

    public function testIncrementAndAccumulation(): void
    {
        $this->assertSame(1, $this->manager->increment('thread_views', 42));
        $this->assertSame(2, $this->manager->increment('thread_views', 42));
        $this->assertSame(5, $this->manager->increment('thread_views', 42, 3));
        $this->assertSame(1, $this->manager->increment('thread_views', 99));

        $this->assertSame(5, $this->manager->getPendingCount('thread_views', 42));
        $this->assertSame(1, $this->manager->getPendingCount('thread_views', 99));
        $this->assertSame(0, $this->manager->getPendingCount('thread_views', 999));
    }

    public function testResetAndClear(): void
    {
        $this->manager->increment('thread_views', 1, 10);
        $this->manager->increment('thread_views', 2, 20);

        $this->manager->reset('thread_views', 1);
        $this->assertSame(0, $this->manager->getPendingCount('thread_views', 1));
        $this->assertSame(20, $this->manager->getPendingCount('thread_views', 2));

        $this->manager->clear();
        $this->assertSame(0, $this->manager->getPendingCount('thread_views', 2));
    }

    public function testFlushWithCustomPersister(): void
    {
        $this->manager->increment('thread_views', 10, 5);
        $this->manager->increment('user_posts', 7, 2);

        $persisted = [];
        $total = $this->manager->flush(function ($type, $id, $delta) use (&$persisted) {
            $persisted[] = "{$type}:{$id}:{$delta}";
        });

        $this->assertSame(7, $total);
        $this->assertCount(2, $persisted);
        $this->assertContains('thread_views:10:5', $persisted);
        $this->assertContains('user_posts:7:2', $persisted);

        $this->assertSame(0, $this->manager->getPendingCount('thread_views', 10));
    }

    public function testFlushToDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, views INTEGER DEFAULT 0, reply_count INTEGER DEFAULT 0)');
        $pdo->exec('INSERT INTO threads (id, views, reply_count) VALUES (1, 100, 5)');
        $pdo->exec('INSERT INTO threads (id, views, reply_count) VALUES (2, 50, 2)');

        $connection = new Connection($pdo);
        $manager = new CounterCacheManager($connection);

        $manager->increment('thread_views', 1, 15);
        $manager->increment('thread_views', 2, 5);
        $manager->increment('thread_posts', 1, 3);

        $flushed = $manager->flushToDatabase();
        $this->assertSame(23, $flushed);

        $stmt = $pdo->query('SELECT id, views, reply_count FROM threads ORDER BY id ASC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->assertSame(115, (int)$rows[0]['views']);
        $this->assertSame(8, (int)$rows[0]['reply_count']);
        $this->assertSame(55, (int)$rows[1]['views']);
        $this->assertSame(2, (int)$rows[1]['reply_count']);
    }
}
