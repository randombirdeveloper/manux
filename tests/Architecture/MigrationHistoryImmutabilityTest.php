<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class MigrationHistoryImmutabilityTest extends TestCase
{
    public function testReleasedMigrationChecksumsMatchManifest(): void
    {
        $root = dirname(__DIR__, 2);
        $checksums = require $root . '/database/migration-checksums.php';
        $actual = [];

        foreach ($checksums as $file => $expectedHash) {
            $actual[$file] = hash_file('sha256', $root . '/database/migrations/' . $file);
        }

        self::assertSame($checksums, $actual);
    }
}
