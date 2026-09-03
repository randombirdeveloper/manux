<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class EntityMagicMethodPolicyTest extends TestCase
{
    public function testEntitiesDoNotUseGetOrSetMagicMethods(): void
    {
        $dir = dirname(__DIR__, 2) . '/app/Domain/Entities';
        if (!is_dir($dir)) {
            self::assertTrue(true);
            return;
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        $violations = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match('/function\s+__(?:get|set)\s*\(/i', $contents) === 1) {
                $violations[] = $file->getFilename();
            }
        }

        self::assertSame([], $violations);
    }
}
