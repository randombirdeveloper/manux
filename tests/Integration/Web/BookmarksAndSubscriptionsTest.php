<?php

declare(strict_types=1);

namespace Tests\Integration\Web;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Domain\Entities\Bookmark;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\BookmarksController;
use App\Http\Controllers\Web\SubscriptionsController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use PHPUnit\Framework\TestCase;

final class BookmarksAndSubscriptionsTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = function_exists('app') ? app(Connection::class) : new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        } else {
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testBookmarksControllerRedirectsGuests(): void
    {
        $controller = new BookmarksController();
        $request = new Psr7Request('GET', route_path('bookmarks.index'));
        $response = $controller->index($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(route_path('login.post'), (string)$response->getHeaderLine('Location'));
    }

    public function testSubscriptionsControllerRedirectsGuests(): void
    {
        $controller = new SubscriptionsController();
        $request = new Psr7Request('GET', route_path('subscriptions.index'));
        $response = $controller->index($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(route_path('login.post'), (string)$response->getHeaderLine('Location'));
    }

    public function testBookmarksControllerRendersEmptyState(): void
    {
        $_SESSION['user_id'] = 99999;

        $controller = new BookmarksController();
        $request = new Psr7Request('GET', route_path('bookmarks.index'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $html = (string)$response->getBody();
        $this->assertStringContainsString('data-bookmark-empty', $html);
    }

    public function testSubscriptionsControllerRendersEmptyState(): void
    {
        $_SESSION['user_id'] = 99999;

        $controller = new SubscriptionsController();
        $request = new Psr7Request('GET', route_path('subscriptions.index'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $html = (string)$response->getBody();
        $this->assertStringContainsString('data-subscription-empty', $html);
    }

    public function testBookmarksControllerRendersBookmarkedThreads(): void
    {
        $pdo = $this->connection->getPdo();

        $pdo->exec("REPLACE INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES (7101, 'bmark_user', 'bmark@example.com', 'hash', 1, '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO categories (id, name, slug, created_at, updated_at) VALUES (7101, 'General News', 'general-news', '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO threads (id, category_id, user_id, title, slug, content, is_locked, is_pinned, created_at, updated_at) VALUES (7101, 7101, 7101, 'Unique Bookmarked Topic', 'unique-bookmarked-topic', 'Topic body', 0, 0, '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO bookmarks (user_id, thread_id, created_at) VALUES (7101, 7101, '2026-09-01 12:00:00')");

        $_SESSION['user_id'] = 7101;

        $controller = new BookmarksController();
        $request = new Psr7Request('GET', route_path('bookmarks.index'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $html = (string)$response->getBody();
        $this->assertStringContainsString('Unique Bookmarked Topic', $html);
        $this->assertStringContainsString('General News', $html);
        $this->assertStringContainsString('data-bookmark-card', $html);
        $this->assertStringContainsString('data-remove-bookmark', $html);
    }

    public function testSubscriptionsControllerRendersSubscribedThreads(): void
    {
        $pdo = $this->connection->getPdo();

        $pdo->exec("REPLACE INTO users (id, username, email, password_hash, role_id, created_at, updated_at) VALUES (7201, 'sub_user', 'sub@example.com', 'hash', 1, '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO categories (id, name, slug, created_at, updated_at) VALUES (7201, 'Tech Updates', 'tech-updates', '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO threads (id, category_id, user_id, title, slug, content, is_locked, is_pinned, created_at, updated_at) VALUES (7201, 7201, 7201, 'Subscribed Tech Topic', 'subscribed-tech-topic', 'Content', 0, 0, '2026-09-01 10:00:00', '2026-09-01 10:00:00')");
        $pdo->exec("REPLACE INTO thread_subscriptions (user_id, thread_id, created_at) VALUES (7201, 7201, '2026-09-01 12:00:00')");

        $_SESSION['user_id'] = 7201;

        $controller = new SubscriptionsController();
        $request = new Psr7Request('GET', route_path('subscriptions.index'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $html = (string)$response->getBody();
        $this->assertStringContainsString('Subscribed Tech Topic', $html);
        $this->assertStringContainsString('Tech Updates', $html);
        $this->assertStringContainsString('data-subscription-card', $html);
        $this->assertStringContainsString('data-unfollow-thread', $html);
    }
}
