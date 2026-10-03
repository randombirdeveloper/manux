<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Policies\ContentVisibilityPolicy;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RealContainerHttpPipelineTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private Container $container;
    private Router $router;
    private ContentVisibilityPolicy $visibilityPolicy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $this->container = Container::getInstance();
        $this->container->instance(Connection::class, $this->connection);
        $this->container->instance(EntityManager::class, $this->em);

        $this->visibilityPolicy = new ContentVisibilityPolicy();
        $this->container->instance(ContentVisibilityPolicy::class, $this->visibilityPolicy);

        $this->router = new Router();
    }

    public function testContainerResolvesVisibilityPolicy(): void
    {
        self::assertTrue($this->container->has(ContentVisibilityPolicy::class));
        $policy = $this->container->get(ContentVisibilityPolicy::class);
        self::assertInstanceOf(ContentVisibilityPolicy::class, $policy);
    }

    public function testPipelineGuestVsMemberVsModeratorVisibility(): void
    {
        $guestCanView = $this->visibilityPolicy->canView(0, 7, 'thread', 100, 'default', ['status' => 1]);
        self::assertTrue($guestCanView);

        $guestCanViewDeleted = $this->visibilityPolicy->canView(0, 7, 'thread', 100, 'default', ['is_deleted' => 1]);
        self::assertFalse($guestCanViewDeleted);

        $memberCanViewDeleted = $this->visibilityPolicy->canView(5, 5, 'thread', 100, 'default', ['is_deleted' => 1]);
        self::assertFalse($memberCanViewDeleted);

        $modCanViewDeleted = $this->visibilityPolicy->canView(2, 3, 'thread', 100, 'default', ['is_deleted' => 1]);
        self::assertTrue($modCanViewDeleted);
    }

    public function testPipelineTenantIsolationFilter(): void
    {
        $items = [
            ['id' => 1, 'content_type' => 'thread', 'tenant_id' => 'tenant_1', 'status' => 1],
            ['id' => 2, 'content_type' => 'thread', 'tenant_id' => 'tenant_2', 'status' => 1],
        ];

        $tenant1Items = $this->visibilityPolicy->filterBatch(1, 5, $items, 'tenant_1');
        self::assertCount(1, $tenant1Items);
        self::assertSame(1, $tenant1Items[0]['id']);

        $tenant2Items = $this->visibilityPolicy->filterBatch(1, 5, $items, 'tenant_2');
        self::assertCount(1, $tenant2Items);
        self::assertSame(2, $tenant2Items[0]['id']);
    }
}
