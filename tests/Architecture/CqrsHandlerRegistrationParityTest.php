<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\QueryBus;
use App\Providers\CqrsServiceProvider;
use PHPUnit\Framework\TestCase;

final class CqrsHandlerRegistrationParityTest extends TestCase
{
    private function resolveAllCqrsClasses(string $dir, string $suffix): array
    {
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        $classes = [];

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
                $content = file_get_contents($file->getPathname());
                if (preg_match('/namespace\s+([^;]+);/', $content, $matches)) {
                    $namespace = $matches[1];
                    $className = $file->getBasename('.php');
                    $classes[] = $namespace . '\\' . $className;
                }
            }
        }

        sort($classes);
        return $classes;
    }

    public function testAllCommandHandlersAreRegisteredInCommandBus(): void
    {
        $appPath = dirname(__DIR__, 2);
        $commandsDir = $appPath . '/app/Cqrs/Commands';

        $commands = $this->resolveAllCqrsClasses($commandsDir, 'Command.php');
        $this->assertNotEmpty($commands);

        $container = Container::getInstance();
        if (!$container->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)) {
            (new \App\Providers\DatabaseServiceProvider($container))->register();
        }
        if (!$container->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            (new \App\Providers\AuthServiceProvider($container))->register();
        }
        $provider = new CqrsServiceProvider($container);
        $provider->register();

        $bus = $container->get(CommandBus::class);
        $this->assertInstanceOf(CommandBus::class, $bus);

        $reflection = new \ReflectionClass($bus);
        $handlersProp = $reflection->getProperty('handlers');
        $handlersProp->setAccessible(true);
        $registeredHandlers = $handlersProp->getValue($bus);

        $missing = [];
        foreach ($commands as $cmdClass) {
            if (!isset($registeredHandlers[$cmdClass])) {
                $missing[] = $cmdClass;
            }
        }

        $this->assertEmpty(
            $missing,
            'The following CQRS Commands are missing handlers in CommandBus: ' . implode(', ', $missing)
        );
    }

    public function testAllQueryHandlersAreRegisteredInQueryBus(): void
    {
        $appPath = dirname(__DIR__, 2);
        $queriesDir = $appPath . '/app/Cqrs/Queries';

        $queries = $this->resolveAllCqrsClasses($queriesDir, 'Query.php');
        foreach (glob($appPath . '/app/Modules/*/Application/Query', GLOB_ONLYDIR) ?: [] as $modQueryDir) {
            $queries = array_merge($queries, $this->resolveAllCqrsClasses($modQueryDir, 'Query.php'));
        }
        sort($queries);
        $this->assertNotEmpty($queries);

        $container = Container::getInstance();
        if (!$container->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)) {
            (new \App\Providers\DatabaseServiceProvider($container))->register();
        }
        $provider = new CqrsServiceProvider($container);
        $provider->register();

        $bus = $container->get(QueryBus::class);
        $this->assertInstanceOf(QueryBus::class, $bus);

        $reflection = new \ReflectionClass($bus);
        $handlersProp = $reflection->getProperty('handlers');
        $handlersProp->setAccessible(true);
        $registeredHandlers = $handlersProp->getValue($bus);

        $missing = [];
        foreach ($queries as $queryClass) {
            if (!isset($registeredHandlers[$queryClass])) {
                $missing[] = $queryClass;
            }
        }

        $this->assertEmpty(
            $missing,
            'The following CQRS Queries are missing handlers in QueryBus: ' . implode(', ', $missing)
        );
    }
}
