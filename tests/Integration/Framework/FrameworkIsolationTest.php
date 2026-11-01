<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\Config\ArrayConfig;
use Framework\Adapter\Http\StandardPipeline;
use Framework\Adapter\Http\StandardRouter;
use Framework\Adapter\I18n\StandardTranslator;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Application;
use Framework\Constants\HttpStatus;
use Framework\Container\Container;
use Framework\Engine\BootCoordinator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FrameworkIsolationTest extends TestCase
{
    public function testFrameworkBootsWithoutAnyModulesOrPlugins(): void
    {
        $container = new Container();
        $router = new StandardRouter($container);
        $pipeline = new StandardPipeline();
        $translator = new StandardTranslator();
        $stateStore = new FileExtensionStateStore(null, []);
        $coordinator = new BootCoordinator($stateStore);

        $app = new Application($container, $router, $pipeline, $translator, $coordinator);
        $app->boot();

        self::assertSame(0, count($coordinator->getDiscoveredManifests()));
        self::assertNotNull($coordinator->getCurrentSnapshot());
        self::assertSame([], $coordinator->getCurrentSnapshot()->getActiveIds());
    }

    public function testFrameworkReturns404ForUnknownRouteWithoutDatabaseOrAuth(): void
    {
        $container = new Container();
        $router = new StandardRouter($container);
        $pipeline = new StandardPipeline();
        $translator = new StandardTranslator();
        $stateStore = new FileExtensionStateStore(null, []);
        $coordinator = new BootCoordinator($stateStore);

        $app = new Application($container, $router, $pipeline, $translator, $coordinator);
        $app->boot();

        $request = new \App\Http\Psr7Request('GET', '/unknown-route');
        $response = $app->handle($request);

        self::assertSame(HttpStatus::NOT_FOUND->value, $response->getStatusCode());
    }

    public function testFrameworkHealthEndpointReturnsOk(): void
    {
        $container = new Container();
        $router = new StandardRouter($container);
        $pipeline = new StandardPipeline();
        $translator = new StandardTranslator();
        $stateStore = new FileExtensionStateStore(null, []);
        $coordinator = new BootCoordinator($stateStore);

        $app = new Application($container, $router, $pipeline, $translator, $coordinator);
        $app->boot();

        $request = new \App\Http\Psr7Request('GET', '/framework/health');
        $response = $app->handle($request);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertSame('{"status":"ok"}', (string)$response->getBody());
    }

    public function testFrameworkSourceContainsZeroAppOrPluginReferences(): void
    {
        $frameworkDir = \App\Core\Path::base('framework/src');
        self::assertDirectoryExists($frameworkDir);

        $forbidden = ['App\\', 'Plugins\\', 'Database\\'];
        $violations = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($frameworkDir, RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            $sanitized = str_replace('Framework\\Adapter\\Database\\', '', $content);
            foreach ($forbidden as $ns) {
                if (str_contains($sanitized, $ns)) {
                    $violations[] = $file->getPathname() . ' contains forbidden namespace: ' . $ns;
                }
            }
        }

        self::assertSame([], $violations);
    }
}
