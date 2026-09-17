<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class StrictTypesCoverageTest extends TestCase
{
    public function testEveryFirstPartyPhpFileDeclaresStrictTypes(): void
    {
        $violations = [];
        foreach (['app', 'bootstrap', 'config', 'database', 'framework', 'lang', 'routes', 'tests', 'themes'] as $root) {
            $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../' . $root));
            foreach ($directory as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $contents = (string)file_get_contents($file->getPathname());
                if (preg_match('/^(?:#![^\r\n]+\R)?<\?php\s+declare\(strict_types=1\);/', $contents) !== 1) {
                    $violations[] = $file->getPathname();
                }
            }
        }

        self::assertSame([], $violations);
    }
}
