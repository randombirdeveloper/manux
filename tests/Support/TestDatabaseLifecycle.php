<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Container;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use RuntimeException;

final class TestDatabaseLifecycle
{
    private int $sequence = 0;

    public function __construct(
        private readonly string $fixturePath,
        private readonly string $databaseDirectory
    ) {
    }

    public function reset(): string
    {
        Container::setInstance(null);
        $this->resetSession();
        gc_collect_cycles();

        $this->sequence++;
        $databasePath = $this->databaseDirectory . DIRECTORY_SEPARATOR . 'database-' . $this->sequence . '.sqlite';

        if (!copy($this->fixturePath, $databasePath)) {
            throw new RuntimeException('tests.database.fixture_copy_failed');
        }

        $_ENV['DB_DATABASE'] = $databasePath;
        putenv('DB_DATABASE=' . $databasePath);

        $container = new Container();
        $connection = new Connection(['driver' => 'sqlite', 'database' => $databasePath]);
        $entityManager = new EntityManager($connection);
        $container->instance(Connection::class, $connection);
        $container->instance(EntityManager::class, $entityManager);
        $container->instance(EntityStoreInterface::class, $entityManager);
        $permissions = new RbacEngine($entityManager);
        $authorization = new EntityManagerPrincipalAuthorization($entityManager, $permissions);
        $container->instance(RbacEngine::class, $permissions);
        $container->instance(PermissionCheckerInterface::class, $permissions);
        $container->instance(PrincipalAuthorizationInterface::class, $authorization);

        return $databasePath;
    }

    public function clean(): void
    {
        $paths = glob($this->databaseDirectory . DIRECTORY_SEPARATOR . 'database-*.sqlite');

        if ($paths === false) {
            return;
        }

        foreach ($paths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function resetSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
    }
}
