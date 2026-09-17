<?php

declare(strict_types=1);

namespace Tests\Regression;

use PHPUnit\Framework\TestCase;

final class BaselineRegressionTest extends TestCase
{
    public function testBaselineSnapshotExistsAndContainsAllDiscoveredManifests(): void
    {
        $baselinePath = dirname(__DIR__, 2) . '/storage/framework/baseline/system_baseline.json';
        self::assertFileExists($baselinePath);

        $data = json_decode((string)file_get_contents($baselinePath), true);
        self::assertIsArray($data);
        self::assertArrayHasKey('manifests', $data);
        self::assertGreaterThanOrEqual(58, count($data['manifests']));
        self::assertArrayHasKey('forum', $data['manifests']);
        self::assertArrayHasKey('identity_access', $data['manifests']);
    }
}
