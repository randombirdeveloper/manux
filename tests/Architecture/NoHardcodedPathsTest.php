<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoHardcodedPathsTest extends TestCase
{
    private const ALLOWED_PATH_TRAVERSAL_FILES = [
        'app/Core/Path.php',
    ];

    public function testNoDirnameTraversalInAppDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $appDir = $baseDir . '/app';
        $violations = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $pathname = str_replace('\\', '/', $file->getPathname());
            $relativePath = str_starts_with($pathname, $normalizedBase)
                ? substr($pathname, strlen($normalizedBase))
                : ltrim($pathname, '/');

            if (in_array($relativePath, self::ALLOWED_PATH_TRAVERSAL_FILES, true)) {
                continue;
            }

            $content = (string)file_get_contents($pathname);
            if (preg_match('/dirname\s*\(\s*__DIR__/u', $content) === 1) {
                $violations[] = $relativePath . ' uses dirname(__DIR__). Use App\Core\Path instead.';
            }
            if (preg_match('/__DIR__\s*\.\s*[\'"][^\'"]*\/\.\.\//u', $content) === 1) {
                $violations[] = $relativePath . ' uses __DIR__ traversal. Use App\Core\Path instead.';
            }
        }

        self::assertSame([], $violations);
    }

    public function testNoDirnameTraversalInConfigDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $normalizedBase = rtrim(str_replace('\\', '/', $baseDir), '/') . '/';
        $configDir = $baseDir . '/config';
        $violations = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configDir));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $pathname = str_replace('\\', '/', $file->getPathname());
            $relativePath = str_starts_with($pathname, $normalizedBase)
                ? substr($pathname, strlen($normalizedBase))
                : ltrim($pathname, '/');

            $content = (string)file_get_contents($pathname);
            if (preg_match('/dirname\s*\(\s*__DIR__/u', $content) === 1) {
                $violations[] = $relativePath . ' uses dirname(__DIR__). Use App\Core\Path instead.';
            }
            if (preg_match('/__DIR__\s*\.\s*[\'"][^\'"]*\/\.\.\//u', $content) === 1) {
                $violations[] = $relativePath . ' uses __DIR__ traversal. Use App\Core\Path instead.';
            }
        }

        self::assertSame([], $violations);
    }
}
