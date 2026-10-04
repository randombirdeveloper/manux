<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Infrastructure\Persistence\LegacyRepositoryAliasRegistrar;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class LegacyDomainRepositoryInventoryTest extends TestCase
{
    public function testLegacyRepositoryMappingsAllExist(): void
    {
        $reflector = new ReflectionClass(LegacyRepositoryAliasRegistrar::class);
        $constants = $reflector->getConstants();

        self::assertArrayHasKey('MAPPINGS', $constants);
        $mappings = $constants['MAPPINGS'];
        self::assertIsArray($mappings);
        self::assertGreaterThanOrEqual(40, count($mappings));

        $missingLegacy = [];
        $missingCanonical = [];

        foreach ($mappings as $legacy => $canonical) {
            if (!interface_exists($legacy) && !class_exists($legacy)) {
                $missingLegacy[] = $legacy;
            }
            if (!interface_exists($canonical) && !class_exists($canonical)) {
                $missingCanonical[] = $canonical;
            }
        }

        self::assertEmpty($missingLegacy, 'Missing legacy interfaces: ' . implode(', ', $missingLegacy));
        self::assertEmpty($missingCanonical, 'Missing canonical interfaces: ' . implode(', ', $missingCanonical));
    }

    public function testLegacyDomainDirectoryHasExpectedStructure(): void
    {
        $legacyDomainDir = dirname(__DIR__, 2) . '/app/Domain';
        self::assertDirectoryExists($legacyDomainDir);

        $reposDir = $legacyDomainDir . '/Repositories';
        self::assertDirectoryExists($reposDir);

        $files = glob($reposDir . '/*.php') ?: [];
        self::assertNotEmpty($files);
        self::assertGreaterThanOrEqual(30, count($files));
    }
}
