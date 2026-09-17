<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Plugins\PluginDiscoverer;
use App\Plugins\PluginInterface;
use PHPUnit\Framework\TestCase;

final class PluginDiscovererTest extends TestCase
{
    public function testPluginDiscovererFindsAllPluginsDynamically(): void
    {
        $discoverer = new PluginDiscoverer();
        $classes = $discoverer->discoverPluginClasses();

        self::assertNotEmpty($classes);
        self::assertGreaterThanOrEqual(40, count($classes));

        foreach ($classes as $class) {
            self::assertTrue(class_exists($class));
            self::assertTrue(is_subclass_of($class, PluginInterface::class));
        }
    }

    public function testPluginDiscovererInstantiatesPlugins(): void
    {
        $discoverer = new PluginDiscoverer();
        $instances = $discoverer->discoverPlugins();

        self::assertNotEmpty($instances);
        self::assertGreaterThanOrEqual(40, count($instances));

        foreach ($instances as $plugin) {
            self::assertInstanceOf(PluginInterface::class, $plugin);
            self::assertNotEmpty($plugin->getName());
        }
    }

    public function testPluginDiscovererCacheLifecycle(): void
    {
        $tempCache = dirname(__DIR__, 3) . '/storage/framework/cache/test_plugins.cache.php';
        $discoverer = new PluginDiscoverer();

        $count = $discoverer->compileCache($tempCache);
        self::assertGreaterThan(0, $count);
        self::assertFileExists($tempCache);

        $cleared = $discoverer->clearCache($tempCache);
        self::assertTrue($cleared);
        self::assertFileDoesNotExist($tempCache);
    }
}
