<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Console\Commands\ConfigCacheCommand;
use App\Console\Commands\ConfigClearCommand;
use App\Console\Commands\ContainerCacheCommand;
use App\Console\Commands\ContainerClearCommand;
use App\Console\Commands\RouteCacheCommand;
use App\Console\Commands\RouteClearCommand;
use App\Core\Config;
use App\Core\ConfigLoader;
use App\Core\Container;
use App\Core\Path;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class RouteAndConfigCacheTest extends TestCase
{
    private string $tempRouteCache;
    private string $tempConfigCache;
    private string $tempContainerCache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempRouteCache = Path::storage('framework/cache/test_routes.cache.php');
        $this->tempConfigCache = Path::storage('framework/cache/test_config.cache.php');
        $this->tempContainerCache = Path::storage('framework/cache/test_container.cache.php');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempRouteCache)) {
            unlink($this->tempRouteCache);
        }
        if (file_exists($this->tempConfigCache)) {
            unlink($this->tempConfigCache);
        }
        if (file_exists($this->tempContainerCache)) {
            unlink($this->tempContainerCache);
        }
        RouteCatalog::clearCache();
        ConfigLoader::clearCache();
        Container::clearCache();
        parent::tearDown();
    }

    public function testRouteCompilationAndLoadingFromCache(): void
    {
        $catalog = new RouteCatalog();
        $count = $catalog->compileCache($this->tempRouteCache);

        self::assertGreaterThan(0, $count);
        self::assertFileExists($this->tempRouteCache);

        $newCatalog = new RouteCatalog();
        $cachedData = ConfigLoader::loadFile($this->tempRouteCache);
        self::assertIsArray($cachedData);
        self::assertCount($count, $cachedData);

        self::assertTrue(RouteCatalog::clearCache($this->tempRouteCache));
        self::assertFileDoesNotExist($this->tempRouteCache);
    }

    public function testConfigCompilationAndLoadingFromCache(): void
    {
        $count = ConfigLoader::compileCache($this->tempConfigCache);

        self::assertGreaterThan(0, $count);
        self::assertFileExists($this->tempConfigCache);

        $cachedConfigs = ConfigLoader::loadFile($this->tempConfigCache);
        self::assertIsArray($cachedConfigs);
        self::assertArrayHasKey('app', $cachedConfigs);
        self::assertArrayHasKey('database', $cachedConfigs);

        self::assertTrue(ConfigLoader::clearCache($this->tempConfigCache));
        self::assertFileDoesNotExist($this->tempConfigCache);
    }

    public function testRouteCacheAndClearCommandsExecuteSuccessfully(): void
    {
        $translator = new Translator();
        $cacheCmd = new RouteCacheCommand($translator);
        $clearCmd = new RouteClearCommand($translator);

        self::assertSame('route:cache', $cacheCmd->getName());
        self::assertSame('route:clear', $clearCmd->getName());
        self::assertNotEmpty($cacheCmd->getDescription());
        self::assertNotEmpty($clearCmd->getDescription());

        ob_start();
        $status = $cacheCmd->execute([]);
        $output = ob_get_clean();
        self::assertSame(0, $status);

        ob_start();
        $clearStatus = $clearCmd->execute([]);
        $clearOutput = ob_get_clean();
        self::assertSame(0, $clearStatus);
    }

    public function testConfigCacheAndClearCommandsExecuteSuccessfully(): void
    {
        $translator = new Translator();
        $cacheCmd = new ConfigCacheCommand($translator);
        $clearCmd = new ConfigClearCommand($translator);

        self::assertSame('config:cache', $cacheCmd->getName());
        self::assertSame('config:clear', $clearCmd->getName());
        self::assertNotEmpty($cacheCmd->getDescription());
        self::assertNotEmpty($clearCmd->getDescription());

        ob_start();
        $status = $cacheCmd->execute([]);
        $output = ob_get_clean();
        self::assertSame(0, $status);

        ob_start();
        $clearStatus = $clearCmd->execute([]);
        $clearOutput = ob_get_clean();
        self::assertSame(0, $clearStatus);
    }

    public function testContainerCompilationAndLoadingFromCache(): void
    {
        $container = new Container();
        $container->bind('test_alias', Container::class);

        $count = $container->compileCache($this->tempContainerCache);
        self::assertGreaterThanOrEqual(1, $count);
        self::assertFileExists($this->tempContainerCache);

        $newContainer = new Container();
        $loaded = $newContainer->loadCompiledCache($this->tempContainerCache);
        self::assertTrue($loaded);
        self::assertTrue($newContainer->has('test_alias'));
    }

    public function testContainerCacheAndClearCommandsExecuteSuccessfully(): void
    {
        $container = new Container();
        $translator = new Translator();
        $cacheCmd = new ContainerCacheCommand($container, $translator);
        $clearCmd = new ContainerClearCommand($translator);

        self::assertSame('container:cache', $cacheCmd->getName());
        self::assertSame('container:clear', $clearCmd->getName());
        self::assertNotEmpty($cacheCmd->getDescription());
        self::assertNotEmpty($clearCmd->getDescription());

        ob_start();
        $status = $cacheCmd->execute([]);
        $output = ob_get_clean();
        self::assertSame(0, $status);

        ob_start();
        $clearStatus = $clearCmd->execute([]);
        $clearOutput = ob_get_clean();
        self::assertSame(0, $clearStatus);
    }
}
