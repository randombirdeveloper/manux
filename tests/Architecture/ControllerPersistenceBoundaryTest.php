<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ControllerPersistenceBoundaryTest extends TestCase
{
    public function testControllersDependOnPortsInsteadOfPersistenceDetails(): void
    {
        $violations = [];
        $root = dirname(__DIR__, 2) . '/app/Http/Controllers';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));

        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }

            $contents = (string)file_get_contents($file->getPathname());
            if (preg_match('/App\\\\(?:Database|Infrastructure)\\\\|new\s+(?:EntityManager|Connection)\b|getConnection\s*\(|->(?:query|prepare|exec)\s*\(|\b(?:SELECT|INSERT|UPDATE|DELETE)\s+/i', $contents) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }
}
