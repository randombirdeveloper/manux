<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\HybridCacheManager;
use App\Console\Commands\CacheStatsCommand;
use App\Console\Commands\DbQueryLogCommand;
use App\Console\Commands\DebugContainerCommand;
use App\Console\Commands\DebugRoutesCommand;
use App\Console\Commands\ContainerCacheCommand;
use App\Console\Commands\ContainerClearCommand;
use App\Console\Commands\HealthCheckCommand;
use App\Core\Container;
use App\Database\Connection;
use App\Database\QueryProfiler;
use App\Http\Router;
use App\Application\Contracts\ReadinessProbeInterface;
use App\Console\Commands\DevWatchCommand;
use App\Console\Commands\DoctorCommand;
use App\Console\Commands\MakeCommandCommand;
use App\Console\Commands\MakeMiddlewareCommand;
use PDO;
use PHPUnit\Framework\TestCase;

final class DebugCliCommandsTest extends TestCase
{
    public function testDebugRoutesCommandExecutesSuccessfully(): void
    {
        $router = new Router();
        $router->get('/test-route', static fn (): array => []);

        $cmd = new DebugRoutesCommand($router);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('/test-route', $output);
    }

    public function testDebugContainerCommandListsBindings(): void
    {
        $container = new Container();
        $container->bind('sample_service', static fn (): string => 'hello');

        $cmd = new DebugContainerCommand($container);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('sample_service', $output);
    }

    public function testCacheStatsCommandOutputsMetrics(): void
    {
        $cache = new HybridCacheManager();
        $cache->set('item1', 'val1', 60);
        $cache->get('item1');

        $cmd = new CacheStatsCommand($cache);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('1', $output);
    }

    public function testDbQueryLogCommandDisplaysQueriesAndAlerts(): void
    {
        $profiler = new QueryProfiler();
        $profiler->record('SELECT * FROM forums WHERE id = 1', 15.0);

        $cmd = new DbQueryLogCommand($profiler);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('SELECT * FROM forums WHERE id = 1', $output);
    }

    public function testHealthCheckCommandReturnsHealthyStatus(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $probe = new \App\Infrastructure\Monitoring\SystemReadinessProbe($conn, new \App\Search\SearchManager());
        $cache = new HybridCacheManager();
        $cmd = new HealthCheckCommand($probe, $cache);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('UP', $output);
    }

    public function testContainerCacheAndClearCommandsExecuteSuccessfully(): void
    {
        $container = new Container();
        $cacheCmd = new ContainerCacheCommand($container);

        ob_start();
        $cacheExit = $cacheCmd->execute([]);
        $cacheOutput = (string)ob_get_clean();

        self::assertSame(0, $cacheExit);
        self::assertNotEmpty($cacheOutput);

        $clearCmd = new ContainerClearCommand();
        ob_start();
        $clearExit = $clearCmd->execute([]);
        $clearOutput = (string)ob_get_clean();

        self::assertSame(0, $clearExit);
        self::assertNotEmpty($clearOutput);
    }

    public function testDoctorCommandExecutesSuccessfully(): void
    {
        $probe = new class () implements ReadinessProbeInterface {
            public function checks(): array
            {
                return ['database' => true, 'redis' => true, 'storage' => true];
            }
            public function detailedChecks(): array
            {
                return [];
            }
        };

        $cache = new HybridCacheManager();
        $cmd = new DoctorCommand($probe, $cache);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(0, $exitCode);
        self::assertStringContainsString('SUCCESS', $output);
    }

    public function testDoctorCommandReturnsErrorOnFailure(): void
    {
        $probe = new class () implements ReadinessProbeInterface {
            public function checks(): array
            {
                return ['database' => false, 'redis' => false, 'storage' => false];
            }
            public function detailedChecks(): array
            {
                return [];
            }
        };

        $cmd = new DoctorCommand($probe);

        ob_start();
        $exitCode = $cmd->execute([]);
        $output = (string)ob_get_clean();

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('ERROR', $output);
    }

    public function testDevWatchCommandRunsOnceSuccessfully(): void
    {
        $cmd = new DevWatchCommand();

        ob_start();
        $code = $cmd->execute(['--once']);
        $out = (string)ob_get_clean();

        self::assertSame(0, $code);
        self::assertNotEmpty($out);
    }

    public function testMakeCommandCommandGeneratesFiles(): void
    {
        $cmd = new MakeCommandCommand();

        ob_start();
        $codeErr = $cmd->execute([]);
        ob_get_clean();
        self::assertSame(1, $codeErr);

        $testName = 'SampleTest' . uniqid();
        ob_start();
        $codeOk = $cmd->execute([$testName]);
        $out = (string)ob_get_clean();

        self::assertSame(0, $codeOk);
        self::assertStringContainsString('SUCCESS', $out);

        $commandFile = dirname(__DIR__, 2) . '/app/Application/Commands/' . $testName . 'Command.php';
        $handlerFile = dirname(__DIR__, 2) . '/app/Application/Commands/' . $testName . 'Handler.php';

        self::assertFileExists($commandFile);
        self::assertFileExists($handlerFile);

        @unlink($commandFile);
        @unlink($handlerFile);
    }

    public function testMakeMiddlewareCommandGeneratesFile(): void
    {
        $cmd = new MakeMiddlewareCommand();

        ob_start();
        $codeErr = $cmd->execute([]);
        ob_get_clean();
        self::assertSame(1, $codeErr);

        $testName = 'SampleTest' . uniqid();
        ob_start();
        $codeOk = $cmd->execute([$testName]);
        $out = (string)ob_get_clean();

        self::assertSame(0, $codeOk);
        self::assertStringContainsString('SUCCESS', $out);

        $middlewareFile = dirname(__DIR__, 2) . '/app/Http/Middlewares/' . $testName . 'Middleware.php';
        self::assertFileExists($middlewareFile);

        @unlink($middlewareFile);
    }
}
