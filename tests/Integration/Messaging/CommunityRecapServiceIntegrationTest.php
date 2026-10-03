<?php

declare(strict_types=1);

namespace Tests\Integration\Messaging;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Modules\Messaging\Application\Service\CommunityRecapService;
use PHPUnit\Framework\TestCase;

final class CommunityRecapServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private CommunityRecapService $recapService;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->recapService = new CommunityRecapService($this->connection);
    }

    public function testGenerateCommunityRecapWithData(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, status, is_active, created_at, updated_at) VALUES (1, 'recap_user', 'recap@example.com', 'hash', 1, 1, 1, '$now', '$now')");
        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, description, is_active, created_at, updated_at) VALUES (1, 1, 'General', 'general', 'desc', 1, '$now', '$now')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, is_pinned, is_locked, views, created_at, updated_at) VALUES (1, 1, 1, 1, 'Trending Thread Today', 'trending-thread', 0, 0, 500, '$now', '$now')");
        $pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES (1, 1, 1, 'Inspiring reply', '$now', '$now')");

        $recap = $this->recapService->generateCommunityRecap('weekly', 1);

        self::assertSame('weekly', $recap['period']);
        self::assertGreaterThanOrEqual(1, $recap['statistics']['new_threads']);
        self::assertGreaterThanOrEqual(1, $recap['statistics']['new_posts']);
        self::assertNotEmpty($recap['top_threads']);
        self::assertSame('Trending Thread Today', $recap['top_threads'][0]['title']);
    }

    public function testGenerateUserPersonalRecap(): void
    {
        $pdo = $this->connection->getPdo();
        $now = date('Y-m-d H:i:s');

        $pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, status, is_active, created_at, updated_at) VALUES (2, 'active_member', 'active@example.com', 'hash', 1, 1, 1, '$now', '$now')");
        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, description, is_active, created_at, updated_at) VALUES (2, 1, 'Talk', 'talk', 'desc', 1, '$now', '$now')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, is_pinned, is_locked, views, created_at, updated_at) VALUES (2, 1, 2, 2, 'My Personal Thread', 'personal-thread', 0, 0, 10, '$now', '$now')");
        $pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES (2, 2, 2, 'My message', '$now', '$now')");

        $userRecap = $this->recapService->generateUserPersonalRecap(2, 'weekly', 1);

        self::assertSame(2, $userRecap['user_id']);
        self::assertSame(1, $userRecap['personal_stats']['threads_created']);
        self::assertSame(1, $userRecap['personal_stats']['posts_written']);
    }
}
