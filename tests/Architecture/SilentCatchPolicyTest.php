<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class SilentCatchPolicyTest extends TestCase
{
    private function scannedDirectories(): array
    {
        $root = dirname(__DIR__, 2);
        return [
            $root . '/app',
            $root . '/extensions',
        ];
    }

    public function testNoEmptyCatchBlocksInApp(): void
    {
        $violations = [];

        foreach ($this->scannedDirectories() as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = (string)file_get_contents($file->getPathname());

                if (preg_match('/catch\s*\([^)]+\)\s*\{\s*\}/', $content, $matches)) {
                    $violations[] = $file->getPathname();
                }
            }
        }

        $this->assertEmpty($violations, 'Empty catch blocks found in: ' . implode(', ', $violations));
    }

    public function testCatchBlocksContainMeaningfulHandling(): void
    {
        $violations = [];

        foreach ($this->scannedDirectories() as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
            foreach ($iterator as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $content = (string)file_get_contents($file->getPathname());

                if (preg_match_all('/catch\s*\((?:\\\\)?(?:Throwable|Exception)\s+\$(\w+)\)\s*\{([^}]+)\}/s', $content, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $body = trim($match[2]);
                        if ($body === '' || $body === 'return;' || $body === 'return null;') {
                            $violations[] = $file->getPathname();
                        }
                    }
                }
            }
        }

        $this->assertEmpty($violations, 'Unsafe silent swallowing found in: ' . implode(', ', $violations));
    }
}

