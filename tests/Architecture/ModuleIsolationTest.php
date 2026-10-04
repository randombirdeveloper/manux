<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ModuleIsolationTest extends TestCase
{
    private const MODULES = [
        'Discovery',
        'Engagement',
        'Experience',
        'Forum',
        'IdentityAccess',
        'Messaging',
        'Moderation',
        'Operations',
    ];

    public function testModuleDomainLayersDoNotImportOtherModuleInfrastructure(): void
    {
        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $violations = [];

        foreach (self::MODULES as $module) {
            $domainDir = $modulesDir . '/' . $module . '/Domain';
            if (!is_dir($domainDir)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($domainDir));
            foreach ($iterator as $file) {
                if ($file->isDir() || $file->getExtension() !== 'php') {
                    continue;
                }

                $filePath = $file->getPathname();
                $content = (string)file_get_contents($filePath);

                foreach (self::MODULES as $otherModule) {
                    if ($otherModule === $module) {
                        continue;
                    }

                    $forbiddenPattern = "/use\\s+App\\\\Modules\\\\{$otherModule}\\\\(Infrastructure|Http|Controllers)\\\\/";
                    if (preg_match($forbiddenPattern, $content, $matches)) {
                        $violations[] = "File {$filePath} directly imports {$otherModule} internal layer: {$matches[0]}";
                    }
                }
            }
        }

        self::assertEmpty($violations, "Module domain isolation violations found:\n" . implode("\n", $violations));
    }

    public function testModuleDomainLayersDoNotDependOnFrameworkHttpDirectly(): void
    {
        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $violations = [];

        foreach (self::MODULES as $module) {
            $domainDir = $modulesDir . '/' . $module . '/Domain';
            if (!is_dir($domainDir)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($domainDir));
            foreach ($iterator as $file) {
                if ($file->isDir() || $file->getExtension() !== 'php') {
                    continue;
                }

                $filePath = $file->getPathname();
                $content = (string)file_get_contents($filePath);

                if (preg_match('/use\\s+App\\\\Http\\\\Controllers\\\\/', $content)) {
                    $violations[] = "Domain file {$filePath} imports Http Controller";
                }
            }
        }

        self::assertEmpty($violations, "Domain files must not depend on Http Controllers:\n" . implode("\n", $violations));
    }
}
