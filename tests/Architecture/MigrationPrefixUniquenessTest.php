<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class MigrationPrefixUniquenessTest extends TestCase
{
    public function testNewMigrationsDoNotIntroduceDuplicatePrefixes(): void
    {
        $root = dirname(__DIR__, 2);
        $migrationsDir = $root . '/database/migrations';
        $checksums = (array)\App\Core\FileLoader::load('database.migration_checksums');

        $migrationFiles = glob($migrationsDir . '/*.php');
        self::assertIsArray($migrationFiles);

        $prefixMap = [];
        foreach ($migrationFiles as $path) {
            $filename = basename($path);
            if (preg_match('/^(\d+)/', $filename, $matches) === 1) {
                $prefix = $matches[1];
                $prefixMap[$prefix][] = $filename;
            }
        }

        $violations = [];
        foreach ($migrationFiles as $path) {
            $filename = basename($path);
            if (isset($checksums[$filename])) {
                continue;
            }

            if (preg_match('/^(\d+)/', $filename, $matches) === 1) {
                $prefix = $matches[1];
                if (isset($prefixMap[$prefix]) && count($prefixMap[$prefix]) > 1) {
                    $violations[] = $filename . ' (prefix: ' . $prefix . ')';
                }
            }
        }

        self::assertSame([], $violations, 'New migrations must not introduce duplicate prefixes.');
    }
}
