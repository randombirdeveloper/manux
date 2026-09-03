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

        $pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, title TEXT)');
        $pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, content TEXT)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, email TEXT)');
        $pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, description TEXT)');

        $this->connection = $this->createMock(Connection::class);
        $this->connection->method('getPdo')->willReturn($pdo);

        $this->fallback = new DatabaseSearchFallback($this->connection);
    }

    public function testLimitClampingEnforcesBoundsBetween1And100(): void
    {
        $pdo = $this->connection->getPdo();
        for ($i = 1; $i <= 120; $i++) {
            $pdo->exec("INSERT INTO threads (id, title) VALUES ({$i}, 'Discussion Topic {$i}')");
        }

        $minResults = $this->fallback->search('threads', 'Discussion', -10);
        self::assertCount(1, $minResults);

        $maxResults = $this->fallback->search('threads', 'Discussion', 500);
        self::assertCount(100, $maxResults);
    }

    public function testIndexMappingAndHighlightGenerationForThreads(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO threads (id, title) VALUES (1, 'Advanced Architecture and CQRS in PHP')");
        $pdo->exec("INSERT INTO threads (id, title) VALUES (2, 'Unrelated Topic')");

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
        $pdo->exec("INSERT INTO posts (id, content) VALUES (10, 'Here is the comprehensive solution to your problem.')");
        $pdo->exec("INSERT INTO users (id, username, email) VALUES (5, 'john_doe', 'john@example.com')");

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
