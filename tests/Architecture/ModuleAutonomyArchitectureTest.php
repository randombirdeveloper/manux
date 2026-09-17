<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Core\Features\FeatureManifest;
use App\Core\Features\FeatureProviderInterface;
use PHPUnit\Framework\TestCase;

final class ModuleAutonomyArchitectureTest extends TestCase
{
    public function testEveryModuleDirectoryHasAValidServiceProvider(): void
    {
        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $moduleDirectories = glob($modulesDir . '/*', GLOB_ONLYDIR) ?: [];

        self::assertNotEmpty($moduleDirectories);

        foreach ($moduleDirectories as $dir) {
            $moduleName = basename($dir);
            $providerClass = "App\\Modules\\{$moduleName}\\{$moduleName}ServiceProvider";

            self::assertTrue(
                class_exists($providerClass),
                "Module '{$moduleName}' must define a ServiceProvider: {$providerClass}"
            );

            self::assertTrue(
                is_subclass_of($providerClass, FeatureProviderInterface::class),
                "ServiceProvider '{$providerClass}' must implement FeatureProviderInterface"
            );

            self::assertTrue(
                method_exists($providerClass, 'manifest'),
                "ServiceProvider '{$providerClass}' must define static method manifest()"
            );

            $manifest = $providerClass::manifest();
            self::assertInstanceOf(
                FeatureManifest::class,
                $manifest,
                "manifest() in '{$providerClass}' must return an instance of FeatureManifest"
            );
        }
    }

    public function testDatabaseServiceProviderDoesNotDirectlyInstantiateModuleProviders(): void
    {
        $databaseProviderFile = dirname(__DIR__, 2) . '/app/Providers/DatabaseServiceProvider.php';
        self::assertFileExists($databaseProviderFile);

        $content = (string)file_get_contents($databaseProviderFile);

        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $moduleDirectories = glob($modulesDir . '/*', GLOB_ONLYDIR) ?: [];

        $violations = [];
        foreach ($moduleDirectories as $dir) {
            $moduleName = basename($dir);
            $providerClass = "{$moduleName}ServiceProvider";
            if (str_contains($content, "new {$providerClass}(") || str_contains($content, "new \\App\\Modules\\{$moduleName}\\{$providerClass}(")) {
                $violations[] = "DatabaseServiceProvider directly instantiates {$providerClass}";
            }
        }

        self::assertEmpty(
            $violations,
            "DatabaseServiceProvider must remain decoupled from specific modules. Violations:\n" . implode("\n", $violations)
        );
    }
}
