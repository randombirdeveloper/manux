<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ServiceLocatorBudgetTest extends TestCase
{
    private const TOTAL_APP_BUDGET = 1650;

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

    public function testTotalServiceLocatorCallsWithinBudget(): void
    {
        $appDir = dirname(__DIR__, 2) . '/app';
        $totalCount = 0;

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
        foreach ($iterator as $file) {
            if ($file->isDir() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            $totalCount += preg_match_all("/\\bapp\\s*\\(/", $content);
        }

        self::assertLessThanOrEqual(
            self::TOTAL_APP_BUDGET,
            $totalCount,
            "Total app() calls ({$totalCount}) exceeded budget (" . self::TOTAL_APP_BUDGET . ")"
        );
    }
}
