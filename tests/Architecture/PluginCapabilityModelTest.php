<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Path;
use App\Plugins\CapabilityEnforcer;
use App\Plugins\Exceptions\PluginCapabilityException;
use App\Plugins\PluginCapability;
use App\Plugins\PluginManifest;
use PHPUnit\Framework\TestCase;

final class PluginCapabilityModelTest extends TestCase
{
    public function testPluginCapabilityArchitectureComponentsExist(): void
    {
        self::assertTrue(enum_exists(PluginCapability::class));
        self::assertTrue(class_exists(PluginManifest::class));
        self::assertTrue(class_exists(CapabilityEnforcer::class));
        self::assertTrue(class_exists(PluginCapabilityException::class));
    }

    public function testPluginExtensionManifestsDeclareValidCapabilities(): void
    {
        $pluginsDir = Path::app('Plugins');
        $extensionFiles = glob($pluginsDir . '/*/extension.json');

        self::assertNotEmpty($extensionFiles);

        foreach ($extensionFiles as $file) {
            $manifest = PluginManifest::fromFile($file);
            self::assertNotEmpty($manifest->getId(), "Manifest at {$file} must have a non-empty ID");
            self::assertNotEmpty($manifest->getCapabilities(), "Plugin '{$manifest->getId()}' must declare at least one capability");
            self::assertNotEmpty($manifest->getContractVersion(), "Plugin '{$manifest->getId()}' must specify a contractVersion");
        }
    }
}
