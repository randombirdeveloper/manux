<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ServiceLocatorBudgetTest extends TestCase
{
    private const TOTAL_APP_BUDGET = 1500;
    private const CORE_BUDGET = 0;
    private const EXTENSIONS_BUDGET = 0;

    public function testDomainLayersHaveZeroServiceLocatorCalls(): void
    {
        $domainDirs = [
            dirname(__DIR__, 2) . '/app/Domain',
        ];

        $modulesDir = dirname(__DIR__, 2) . '/app/Modules';
        $moduleDirectories = glob($modulesDir . '/*', GLOB_ONLYDIR) ?: [];
        foreach ($moduleDirectories as $dir) {
            $domainSubDir = $dir . '/Domain';
            if (is_dir($domainSubDir)) {
                $domainDirs[] = $domainSubDir;
            }
        }

        $violations = [];
        foreach ($domainDirs as $dir) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if ($file->isDir() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = (string)file_get_contents($file->getPathname());
                if (preg_match_all("/\\bapp\\s*\\(/", $content, $matches)) {
                    $violations[] = "{$file->getPathname()} contains " . count($matches[0]) . " app() calls";
                }
            }
        }

        self::assertEmpty($violations, "Domain layer must have zero app() calls:\n" . implode("\n", $violations));
    }

    public function testFrameworkAndMarketplaceHaveZeroServiceLocatorCalls(): void
    {
        $root = dirname(__DIR__, 2);
        $zeroDirs = [
            $root . '/framework/src',
            $root . '/services/marketplace/src',
        ];

        $violations = [];
        foreach ($zeroDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if ($file->isDir() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = (string)file_get_contents($file->getPathname());
                if (preg_match_all("/\\bapp\\s*\\(/", $content, $matches)) {
                    $violations[] = "{$file->getPathname()} contains " . count($matches[0]) . " app() calls";
                }
            }
        }

        self::assertEmpty($violations, "Framework and marketplace layers must have zero app() calls:\n" . implode("\n", $violations));
    }

    public function testCoreAndExtensionsServiceLocatorCallsWithinBudget(): void
    {
        $root = dirname(__DIR__, 2);
        $coreCount = $this->countAppCallsInDir($root . '/app/Core');
        $extCount = $this->countAppCallsInDir($root . '/extensions');

        self::assertLessThanOrEqual(
            self::CORE_BUDGET,
            $coreCount,
            "app/Core app() calls ({$coreCount}) exceeded budget (" . self::CORE_BUDGET . ")"
        );

        self::assertLessThanOrEqual(
            self::EXTENSIONS_BUDGET,
            $extCount,
            "extensions app() calls ({$extCount}) exceeded budget (" . self::EXTENSIONS_BUDGET . ")"
        );
    }

    public function testTotalServiceLocatorCallsWithinBudget(): void
    {
        $appDir = dirname(__DIR__, 2) . '/app';
        $totalCount = $this->countAppCallsInDir($appDir);

        self::assertLessThanOrEqual(
            self::TOTAL_APP_BUDGET,
            $totalCount,
            "Total app() calls ({$totalCount}) exceeded budget (" . self::TOTAL_APP_BUDGET . ")"
        );
    }

    private function countAppCallsInDir(string $dir): int
    {
        if (!is_dir($dir)) {
            return 0;
        }

        $totalCount = 0;
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($iterator as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            $totalCount += (int)preg_match_all('/(?<!->|::|\bfunction\s)\bapp\s*\(/', $content);
        }

        return $totalCount;
    }
}
