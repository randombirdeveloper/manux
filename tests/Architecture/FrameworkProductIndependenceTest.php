<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FrameworkProductIndependenceTest extends TestCase
{
    public function testFrameworkLayerHasZeroGlobalAppCalls(): void
    {
        $frameworkDir = dirname(__DIR__, 2) . '/framework/src';
        self::assertDirectoryExists($frameworkDir);

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($frameworkDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            if (preg_match('/\bapp\s*\(/', $content) === 1) {
                $violations[] = $file->getPathname() . ' calls global app() helper';
            }
        }

        self::assertSame([], $violations);
    }

    public function testFrameworkEngineHasNoSingletonContainerUsage(): void
    {
        $engineDir = dirname(__DIR__, 2) . '/framework/src/Engine';
        self::assertDirectoryExists($engineDir);

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($engineDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            if (str_contains($content, 'Container::getInstance()')) {
                $violations[] = $file->getPathname() . ' uses Container::getInstance()';
            }
        }

        self::assertSame([], $violations);
    }
}
