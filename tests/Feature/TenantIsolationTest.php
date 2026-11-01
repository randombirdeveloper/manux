<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository;
use PHPUnit\Framework\TestCase;

final class TenantIsolationTest extends TestCase
{
    private Connection $connection;
    private PostReactionRepositoryInterface $repository;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabasePostReactionRepository($this->connection);
    }

    public function testReactionsAreIsolatedByTenant(): void
    {
        $tenant1 = 1;
        $tenant2 = 2;
        $postId = 100;
        $userId = 55;

        $this->repository->addIfAbsent($tenant1, $postId, $userId, 'like');

        $tenant1Summary = $this->repository->summariesForPosts($tenant1, [$postId], $userId);
        $tenant2Summary = $this->repository->summariesForPosts($tenant2, [$postId], $userId);

        self::assertSame(1, $tenant1Summary[$postId]['total']);
        self::assertTrue($tenant1Summary[$postId]['reactions'][0]['reacted_by_me']);

        self::assertSame(0, $tenant2Summary[$postId]['total']);
        self::assertEmpty($tenant2Summary[$postId]['reactions']);
    }

    public function testRemovingReactionInOneTenantDoesNotAffectAnother(): void
    {
        $tenant1 = 1;
        $tenant2 = 2;
        $postId = 100;
        $userId = 55;

        $this->repository->addIfAbsent($tenant1, $postId, $userId, 'love');
        $this->repository->addIfAbsent($tenant2, $postId, $userId, 'love');

        $this->repository->remove($tenant1, $postId, $userId, 'love');

        $tenant1Summary = $this->repository->summariesForPosts($tenant1, [$postId], $userId);
        $tenant2Summary = $this->repository->summariesForPosts($tenant2, [$postId], $userId);

        self::assertSame(0, $tenant1Summary[$postId]['total']);
        self::assertSame(1, $tenant2Summary[$postId]['total']);
        self::assertTrue($tenant2Summary[$postId]['reactions'][0]['reacted_by_me']);
    }
}
