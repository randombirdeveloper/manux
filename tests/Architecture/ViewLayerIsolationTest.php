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
        $themesDir = $root . '/themes';

        $violations = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themesDir));

        $forbiddenPatterns = [
            '/\bRepositoryInterface::class\b/',
            '/\bgetPdo\(\)/',
            '/\b->query\(/',
            '/\b->exec\(/',
        ];

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            $relPath = str_replace($root . '/', '', $file->getPathname());

            foreach ($forbiddenPatterns as $pattern) {
                if (preg_match($pattern, $content) === 1) {
                    $violations[] = $relPath . ' matches forbidden pattern ' . $pattern;
                }
            }
        }

        self::assertSame([], $violations, 'View templates must not query repositories or databases directly.');
    }
}
