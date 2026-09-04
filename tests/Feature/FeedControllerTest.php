<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Feed\FeedQueryService;
use App\Database\Connection;
use App\Http\Controllers\Web\FeedController;
use App\Http\Psr7Request;
use PDO;
use PHPUnit\Framework\TestCase;

final class FeedControllerTest extends TestCase
{
    private Connection $connection;
    private FeedController $controller;

    protected function setUp(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE categories (id INTEGER PRIMARY KEY, name TEXT, slug TEXT)');
        $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT)');
        $pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, category_id INTEGER, user_id INTEGER, title TEXT, slug TEXT, created_at TEXT, updated_at TEXT)');
        $pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, thread_id INTEGER, user_id INTEGER, content TEXT, created_at TEXT, updated_at TEXT)');

        $pdo->exec('INSERT INTO categories (id, name, slug) VALUES (1, "General", "general"), (2, "News", "news")');
        $pdo->exec('INSERT INTO users (id, username) VALUES (1, "moderator")');
        $pdo->exec('INSERT INTO threads (id, category_id, user_id, title, slug, created_at, updated_at) VALUES (10, 1, 1, "Welcome Announcement", "welcome-announcement", "2026-09-01 12:00:00", "2026-09-01 12:00:00")');
        $pdo->exec('INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES (100, 10, 1, "Welcome to the new forum!", "2026-09-01 12:00:00", "2026-09-01 12:00:00")');

        $this->connection = new Connection($pdo);
        $port = new \App\Modules\Discovery\Infrastructure\Persistence\DatabaseFeedQueryPort($this->connection);
        $queryService = new FeedQueryService($port);
        $this->controller = new FeedController($queryService, new \App\Seo\Feed\AtomFeedBuilder(), 'https://forum.test');
    }

    public function testIndexReturnsAtomFeedWith200AndETag(): void
    {
        $request = new Psr7Request('GET', '/feed');
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/atom+xml', $response->getHeaderLine('Content-Type'));
        self::assertTrue($response->hasHeader('ETag'));

        $etag = $response->getHeaderLine('ETag');
        self::assertNotEmpty($etag);

        $cachedRequest = new Psr7Request('GET', '/feed', ['If-None-Match' => $etag]);
        $cachedResponse = $this->controller->index($cachedRequest);
        self::assertSame(304, $cachedResponse->getStatusCode());
    }

    public function testCategoryFeedReturnsSpecificCategoryThreads(): void
    {
        $request = new Psr7Request('GET', '/feed/category/general');
        $response = $this->controller->category($request, ['slug' => 'general']);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Welcome Announcement', $body);
        self::assertStringContainsString('https://forum.test/feed/category/general', $body);
    }

    public function testThreadFeedReturnsReplies(): void
    {
        $request = new Psr7Request('GET', '/feed/thread/10');
        $response = $this->controller->thread($request, ['id' => 10]);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Welcome to the new forum!', $body);
    }
}
