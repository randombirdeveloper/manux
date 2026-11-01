<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ViewLayerIsolationTest extends TestCase
{
    public function testTemplatesDoNotContainDirectRepositoryOrDatabaseQueries(): void
    {
        $root = dirname(__DIR__, 2);
        $directories = [
            $root . '/themes',
            $root . '/app/Plugins',
            $root . '/extensions',
        ];

        $forbiddenPatterns = [
            '/\bRepositoryInterface\b/',
            '/\bgetPdo\b/',
            '/\b->query\(/',
            '/\b->exec\(/',
            '/\bEntityManager\b/',
            '/\bQueryBuilder\b/',
            '/<\?php/i',
            '/<\?=/i',
            '/<\?(?!xml)/i',
            '/\?>/',
        ];

        $violations = [];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'twig') {
                    continue;
                }

                $content = (string)file_get_contents($file->getPathname());
                $relPath = str_replace($root . '/', '', str_replace('\\', '/', $file->getPathname()));

                foreach ($forbiddenPatterns as $pattern) {
                    if (preg_match($pattern, $content) === 1) {
                        $violations[] = $relPath . ' matches forbidden pattern ' . $pattern;
                    }
                }
            }
        }

        self::assertSame([], $violations, 'View templates must be pure Twig and must not contain PHP tags or direct queries.');
    }

    public function testNoPhpViewFilesExistInAnyViewDirectory(): void
    {
        $root = dirname(__DIR__, 2);
        $directories = [
            $root . '/themes',
            $root . '/app/Plugins',
            $root . '/extensions',
        ];

        $phpViewFiles = [];

        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                $normalized = str_replace('\\', '/', $file->getPathname());
                $isViewPath = str_contains($normalized, '/themes/')
                    || str_contains($normalized, '/Resources/views/')
                    || str_contains($normalized, '/resources/views/');

                if ($isViewPath && strtolower($file->getExtension()) === 'php') {
                    $phpViewFiles[] = str_replace($root . '/', '', $normalized);
                }
            }
        }

        self::assertSame([], $phpViewFiles, 'All view files must be Twig templates (.twig); zero PHP view files allowed.');
    }
}
