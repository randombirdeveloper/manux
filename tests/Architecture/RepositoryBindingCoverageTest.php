<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Providers\DatabaseServiceProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class RepositoryBindingCoverageTest extends TestCase
{
    public function testAllCanonicalModuleRepositoriesHaveActiveSingletonBindings(): void
    {
        $container = new Container();
        Container::setInstance($container);

        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $em = new EntityManager($conn);

        $container->instance(Connection::class, $conn);
        $container->instance(EntityManager::class, $em);
        $container->instance(\App\Application\Contracts\EntityStoreInterface::class, $em);

        (new DatabaseServiceProvider($container))->register();

        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($modulesDir));
        $interfaces = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), 'RepositoryInterface.php')) {
                continue;
            }

            $path = $file->getPathname();
            if (!str_contains($path, '/Domain/Repository/')) {
                continue;
            }

            $relativePath = str_replace(dirname(__DIR__, 2) . '/app/', '', $path);
            $className = 'App\\' . str_replace(['/', '.php'], ['\\', ''], $relativePath);

            if (interface_exists($className)) {
                $interfaces[] = $className;
            }
        }

        self::assertNotEmpty($interfaces);

        $unbound = [];
        $nonSingletons = [];
        $invalidTypes = [];

        foreach ($interfaces as $interface) {
            if (!$container->has($interface)) {
                $unbound[] = $interface;
                continue;
            }

            $instance1 = $container->get($interface);
            if (!$instance1 instanceof $interface) {
                $invalidTypes[] = $interface;
                continue;
            }

            $instance2 = $container->get($interface);
            if ($instance1 !== $instance2) {
                $nonSingletons[] = $interface;
            }
        }

        self::assertSame([], $unbound);
        self::assertSame([], $invalidTypes);
        self::assertSame([], $nonSingletons);
    }
}
