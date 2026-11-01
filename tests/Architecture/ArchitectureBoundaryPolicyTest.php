<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ArchitectureBoundaryPolicyTest extends TestCase
{
    public function testServicesAndControllersDoNotDependOnPersistenceInfrastructure(): void
    {
        $baseDir = dirname(__DIR__, 2) . '/app';
        $scanRoots = [
            $baseDir . '/Application',
            $baseDir . '/Cqrs',
            $baseDir . '/Http',
            $baseDir . '/View',
            $baseDir . '/Modules/Engagement/Application',
        ];

        $pluginDirs = glob($baseDir . '/Plugins/*');
        if ($pluginDirs !== false) {
            foreach ($pluginDirs as $pluginDir) {
                if (is_dir($pluginDir . '/Services')) {
                    $scanRoots[] = $pluginDir . '/Services';
                }
                if (is_dir($pluginDir . '/Controllers')) {
                    $scanRoots[] = $pluginDir . '/Controllers';
                }
                if (is_dir($pluginDir . '/Infrastructure/Http')) {
                    $scanRoots[] = $pluginDir . '/Infrastructure/Http';
                }
            }
        }

        $violations = [];

        foreach ($scanRoots as $root) {
            if (!is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }

                $path = $file->getPathname();
                if (str_ends_with($path, 'Application/Contracts/EntityStoreInterface.php')) {
                    continue;
                }

                $content = (string)file_get_contents($path);

                if (preg_match('/(?:use\s+PDO\b|\\\\PDO\b|\bPDO::)/', $content) === 1) {
                    $violations[] = $path . ' (PDO usage)';
                }

                if (preg_match('/(?:use\s+App\\\\Database\\\\Connection\b|App\\\\Database\\\\Connection|\bConnection\s+\$)/', $content) === 1) {
                    $violations[] = $path . ' (Connection usage)';
                }

                if (preg_match('/(?:use\s+App\\\\Database\\\\EntityManager\b|App\\\\Database\\\\EntityManager|new\s+EntityManager\b|\bEntityManager\s+\$)/', $content) === 1) {
                    $violations[] = $path . ' (EntityManager usage)';
                }

                if (preg_match('/(?:use\s+App\\\\Application\\\\Contracts\\\\EntityStoreInterface\b|App\\\\Application\\\\Contracts\\\\EntityStoreInterface|\bEntityStoreInterface\s+\$)/', $content) === 1) {
                    $violations[] = $path . ' (EntityStoreInterface usage)';
                }

                if (preg_match('/->(?:prepare|query|exec|getPdo)\s*\(/', $content) === 1) {
                    $violations[] = $path . ' (Raw SQL / PDO method call)';
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testModularApplicationLayersDoNotDependOnConcretePersistenceInfrastructure(): void
    {
        $baseDir = dirname(__DIR__, 2) . '/app/Modules';
        $moduleAppDirs = [
            $baseDir . '/Discovery/Application',
            $baseDir . '/Engagement/Application',
        ];

        $violations = [];
        foreach ($moduleAppDirs as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
            foreach ($iterator as $file) {
                if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }
                $path = $file->getPathname();
                $content = (string)file_get_contents($path);

                if (preg_match('/(?:use\s+PDO\b|\\\\PDO\b|\bPDO::)/', $content) === 1) {
                    $violations[] = $path . ' (PDO usage)';
                }
                if (preg_match('/(?:use\s+App\\\\Database\\\\Connection\b|App\\\\Database\\\\Connection|\bConnection\s+\$)/', $content) === 1) {
                    $violations[] = $path . ' (Connection usage)';
                }
                if (preg_match('/(?:use\s+App\\\\Database\\\\EntityManager\b|App\\\\Database\\\\EntityManager|new\s+EntityManager\b|\bEntityManager\s+\$)/', $content) === 1) {
                    $violations[] = $path . ' (EntityManager usage)';
                }
                if (preg_match('/(?:use\s+App\\\\Database\\\\Query\\\\QueryBuilder\b|App\\\\Database\\\\Query\\\\QueryBuilder)/', $content) === 1) {
                    $violations[] = $path . ' (QueryBuilder usage)';
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testDomainLayerDoesNotUseServiceLocator(): void
    {
        $domainDir = dirname(__DIR__, 2) . '/app/Domain';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($domainDir));
        $violations = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            if (preg_match('/\bapp\s*\(|\bContainer::getInstance\b/', $content) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }
}
