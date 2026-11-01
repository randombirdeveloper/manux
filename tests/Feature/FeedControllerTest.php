<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Discovery\Application\Service\FeedQueryService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\FeedController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class FeedControllerTest extends TestCase
{
    private Connection $connection;
    private FeedController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $em = new EntityManager($this->connection);

        $now = '2026-09-01 12:00:00';
        $em->tableUpsert('categories', ['id' => 1, 'name' => 'General', 'slug' => 'general', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('categories', ['id' => 2, 'name' => 'News', 'slug' => 'news', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('users', ['id' => 1, 'username' => 'moderator', 'email' => 'mod@example.com', 'password_hash' => 'hash', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $em->tableUpsert('threads', ['id' => 10, 'category_id' => 1, 'user_id' => 1, 'title' => 'Welcome Announcement', 'slug' => 'welcome-announcement', 'created_at' => '2026-09-01 12:00:00', 'updated_at' => '2026-09-01 12:00:00'], ['id']);
        $em->tableUpsert('posts', ['id' => 100, 'thread_id' => 10, 'user_id' => 1, 'content' => 'Welcome to the new forum!', 'created_at' => '2026-09-01 12:00:00', 'updated_at' => '2026-09-01 12:00:00'], ['id']);

        $port = new \App\Modules\Discovery\Infrastructure\Persistence\DatabaseFeedQueryPort($this->connection);
        $queryService = new FeedQueryService($port);
        $this->controller = new FeedController($queryService, new \App\Seo\Feed\AtomFeedBuilder(), 'https://forum.test');
    }

    public function testIndexReturnsAtomFeedWith200AndETag(): void
    {
        $request = new Psr7Request('GET', route_path('feed.index'));
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/atom+xml', $response->getHeaderLine('Content-Type'));
        self::assertTrue($response->hasHeader('ETag'));

        $etag = $response->getHeaderLine('ETag');
        self::assertNotEmpty($etag);

        $cachedRequest = new Psr7Request('GET', route_path('feed.index'), ['If-None-Match' => $etag]);
        $cachedResponse = $this->controller->index($cachedRequest);
        self::assertSame(304, $cachedResponse->getStatusCode());
    }

    public function testCategoryFeedReturnsSpecificCategoryThreads(): void
    {
        $request = new Psr7Request('GET', route_path('feed.category', ['slug' => 'general']));
        $response = $this->controller->category($request, ['slug' => 'general']);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Welcome Announcement', $body);
        self::assertStringContainsString('https://forum.test/feed/category/general', $body);
    }

    public function testThreadFeedReturnsReplies(): void
    {
        $request = new Psr7Request('GET', route_path('feed.thread', ['id' => 10]));
        $response = $this->controller->thread($request, ['id' => 10]);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Welcome to the new forum!', $body);
    }

    public function testRssReturnsRssFeedWith200AndItems(): void
    {
        $request = new Psr7Request('GET', route_path('feed.rss'));
        $response = $this->controller->rss($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('application/rss+xml', $response->getHeaderLine('Content-Type'));
        self::assertTrue($response->hasHeader('ETag'));
        $body = (string)$response->getBody();
        self::assertStringContainsString('<rss version="2.0"', $body);
        self::assertStringContainsString('<title>Welcome Announcement</title>', $body);
        self::assertStringContainsString('https://forum.test', $body);
    }
}
