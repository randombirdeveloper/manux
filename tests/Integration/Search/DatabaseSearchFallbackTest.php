<?php

declare(strict_types=1);

namespace Tests\Integration\Search;

use App\Database\Connection;
use App\Infrastructure\Services\DatabaseSearchFallback;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabaseSearchFallbackTest extends TestCase
{
    private Connection $connection;
    private DatabaseSearchFallback $fallback;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->connection = new Connection($pdo);
        (new \App\Database\MigrationRunner($this->connection))->runUp();

        $this->fallback = new DatabaseSearchFallback($this->connection);
    }

    public function testLimitClampingEnforcesBoundsBetween1And100(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        for ($i = 1; $i <= 120; $i++) {
            $pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES ({$i}, 1, 1, 'Discussion Topic {$i}', 'discussion-topic-{$i}', '{$now}', '{$now}')");
        }

        $minResults = $this->fallback->search('threads', 'Discussion', -10);
        self::assertCount(1, $minResults);

        $maxResults = $this->fallback->search('threads', 'Discussion', 500);
        self::assertCount(100, $maxResults);
    }

    public function testIndexMappingAndHighlightGenerationForThreads(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES (1, 1, 1, 'Advanced Architecture and CQRS in PHP', 'cqrs-thread', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES (2, 1, 1, 'Unrelated Topic', 'unrelated-topic', '{$now}', '{$now}')");

        $results = $this->fallback->search('threads', 'CQRS', 10);

        self::assertCount(1, $results);
        self::assertSame(1, (int)$results[0]['id']);
        self::assertArrayHasKey('highlight', $results[0]);
        self::assertArrayHasKey('title', $results[0]['highlight']);
        self::assertStringContainsString('CQRS', $results[0]['highlight']['title']);
    }

    public function testIndexMappingForPostsAndUsers(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES (10, 1, 1, 'Here is the comprehensive solution to your problem.', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES (5, 'john_doe', 'john@example.com', 'h', 2, '{$now}', '{$now}')");

        $postResults = $this->fallback->search('posts', 'solution', 10);
        self::assertCount(1, $postResults);
        self::assertSame(10, (int)$postResults[0]['id']);
        self::assertArrayHasKey('content', $postResults[0]['highlight']);

        $userResults = $this->fallback->search('users', 'example.com', 10);
        self::assertCount(1, $userResults);
        self::assertSame(5, (int)$userResults[0]['id']);
        self::assertArrayHasKey('email', $userResults[0]['highlight']);
    }

    public function testNonMatchingQueryReturnsEmptyArray(): void
    {
        $results = $this->fallback->search('threads', 'NonExistentTermXYZ', 10);
        self::assertSame([], $results);
    }
}
