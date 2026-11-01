<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Modules\Discovery\Application\Service\UnifiedSearchService;
use PHPUnit\Framework\TestCase;

final class UnifiedSearchIntegrationTest extends TestCase
{
    private Connection $connection;
    private UnifiedSearchService $searchService;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = \App\Core\Container::getInstance() ?? new \App\Core\Container();
        \App\Core\Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->searchService = new UnifiedSearchService($this->connection);
    }

    public function testUnifiedSearchFindsThreadAndAnimeMatches(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $pdo->exec("INSERT INTO categories (tenant_id, name, slug, description, is_active, created_at, updated_at) VALUES (1, 'Anime Discussion', 'anime-disc-omni', 'Anime discussion category', 1, '$now', '$now')");
        $catId = (int)$pdo->lastInsertId();

        $pdo->exec("INSERT INTO users (username, email, password_hash, role_id, status, is_active, created_at, updated_at) VALUES ('luffy_king', 'luffy_omni@example.com', 'hash', 1, 1, 1, '$now', '$now')");
        $userId = (int)$pdo->lastInsertId();

        $pdo->exec("INSERT INTO threads (tenant_id, category_id, user_id, title, slug, is_pinned, is_locked, views, created_at, updated_at) VALUES (1, $catId, $userId, 'One Piece Episode 1120 Discussion', 'one-piece-1120', 0, 0, 100, '$now', '$now')");
        $activeThreadId = (int)$pdo->lastInsertId();

        $pdo->exec("INSERT INTO threads (tenant_id, category_id, user_id, title, slug, is_pinned, is_locked, views, created_at, updated_at, deleted_at) VALUES (1, $catId, $userId, 'One Piece Deleted Thread', 'one-piece-deleted', 0, 0, 5, '$now', '$now', '$now')");
        $pdo->exec("INSERT INTO threads (tenant_id, category_id, user_id, title, slug, is_pinned, is_locked, views, created_at, updated_at) VALUES (99, $catId, $userId, 'One Piece Tenant 99 Thread', 'one-piece-t99', 0, 0, 5, '$now', '$now')");

        $pdo->exec("INSERT INTO posts (thread_id, user_id, content, created_at, updated_at) VALUES ($activeThreadId, $userId, 'One Piece gear 5 post', '$now', '$now')");

        $result = $this->searchService->searchOmni('Piece', '1', $userId, 10);

        self::assertSame('Piece', $result['query']);
        self::assertSame(1, $result['facets']['types']['thread']);
        self::assertSame(1, $result['facets']['types']['post']);
        self::assertNotEmpty($result['items']);
        self::assertArrayHasKey('thread', $result['facets']['types']);
    }
}
