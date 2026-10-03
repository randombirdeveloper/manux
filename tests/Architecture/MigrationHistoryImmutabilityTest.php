<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class MigrationHistoryImmutabilityTest extends TestCase
{
    public function testReleasedMigrationChecksumsMatchManifest(): void
    {
        $root = dirname(__DIR__, 2);
        $checksums = \App\Core\FileLoader::load('database.migration_checksums');
        $actual = [];

        foreach ($checksums as $file => $expectedHash) {
            $actual[$file] = hash_file('sha256', $root . '/database/migrations/' . $file);
        }

        self::assertSame($checksums, $actual);

        $transformationsFile = $root . '/database/migration-transformations.json';
        if (file_exists($transformationsFile)) {
            $manifest = json_decode((string)file_get_contents($transformationsFile), true);
            self::assertIsArray($manifest);
            $transformations = $manifest['transformations'] ?? [];
            self::assertIsArray($transformations);
            foreach ($transformations as $file => $entry) {
                self::assertArrayHasKey('original_sha256', $entry);
                self::assertArrayHasKey('transformed_sha256', $entry);
                self::assertSame($entry['transformed_sha256'], hash_file('sha256', $root . '/database/migrations/' . $file));
                self::assertSame($entry['transformed_sha256'], $checksums[$file] ?? null);
            }
        }
    }

    public function testAllMigrationFilesAreCoveredInManifest(): void
    {
        $root = dirname(__DIR__, 2);
        $checksums = \App\Core\FileLoader::load('database.migration_checksums');
        $migrationFiles = glob($root . '/database/migrations/*.php');
        self::assertIsArray($migrationFiles);
        self::assertNotEmpty($migrationFiles);

        $missing = [];
        foreach ($migrationFiles as $path) {
            $file = basename($path);
            if (!isset($checksums[$file])) {
                $missing[] = $file;
            }
        }

        self::assertEmpty($missing, 'The following migration files are missing checksums: ' . implode(', ', $missing));
        self::assertCount(count($migrationFiles), $checksums);
    }
}
