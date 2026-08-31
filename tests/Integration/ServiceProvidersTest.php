<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Auth\Gate;
use App\Auth\RbacEngine;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Providers\AuthServiceProvider;
use App\Providers\BroadcastServiceProvider;
use App\Providers\DatabaseServiceProvider;
use App\Providers\QueueServiceProvider;
use App\Providers\SearchServiceProvider;
use App\Queue\QueueInterface;
use App\Realtime\BroadcastManager;
use App\Search\SearchManager;

final class ServiceProvidersTest extends TestCase
{
    private Container $container;

    public function setUp(): void
    {
        $this->container = Container::getInstance();
    }

    public function testDatabaseServiceProviderRegistersConnectionAndEntityManager(): void
    {
        $provider = new DatabaseServiceProvider($this->container);
        $provider->register();
        $provider->boot();

        $connection = $this->container->get(Connection::class);
        $this->assertTrue($connection instanceof Connection, 'Connection should be resolved from container');

        $em = $this->container->get(EntityManager::class);
        $this->assertTrue($em instanceof EntityManager, 'EntityManager should be resolved from container');
    }

    public function testQueueServiceProviderRegistersQueueInterface(): void
    {
        $provider = new QueueServiceProvider($this->container);
        $provider->register();

        $queue = $this->container->get(QueueInterface::class);
        $this->assertTrue($queue instanceof QueueInterface, 'QueueInterface implementation should be resolved');
    }

    public function testSearchServiceProviderRegistersSearchManager(): void
    {
        $provider = new SearchServiceProvider($this->container);
        $provider->register();

        $searchManager = $this->container->get(SearchManager::class);
        $this->assertTrue($searchManager instanceof SearchManager, 'SearchManager should be resolved');
    }

    public function testBroadcastServiceProviderRegistersBroadcastManager(): void
    {
        $provider = new BroadcastServiceProvider($this->container);
        $provider->register();

        $broadcastManager = $this->container->get(BroadcastManager::class);
        $this->assertTrue($broadcastManager instanceof BroadcastManager, 'BroadcastManager should be resolved');
    }

    public function testAuthServiceProviderRegistersRbacEngineAndGate(): void
    {
        
        $this->container->singleton(EntityManager::class, function () {
            $conn = new Connection(['driver' => 'memory']);
            return new EntityManager($conn);
        });

        $provider = new AuthServiceProvider($this->container);
        $provider->register();

        $rbac = $this->container->get(RbacEngine::class);
        $this->assertTrue($rbac instanceof RbacEngine, 'RbacEngine should be resolved');

        $gate = $this->container->get(Gate::class);
        $this->assertTrue($gate instanceof Gate, 'Gate should be resolved');
    }
}
