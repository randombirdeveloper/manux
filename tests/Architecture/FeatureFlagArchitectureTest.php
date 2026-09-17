<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class FeatureFlagArchitectureTest extends TestCase
{
    public function testFeaturesConfigContainsAllRequiredKeysAndContracts(): void
    {
        $featuresPath = dirname(__DIR__, 2) . '/config/features.php';
        self::assertFileExists($featuresPath);

        $features = \App\Core\FileLoader::load($featuresPath);
        self::assertIsArray($features);

        $requiredKeys = ['graphql', 'theme_marketplace', 'theme_licensing', 'realtime', 's3_storage'];
        foreach ($requiredKeys as $key) {
            self::assertArrayHasKey($key, $features);
            self::assertIsArray($features[$key]);
            self::assertArrayHasKey('enabled', $features[$key]);
            self::assertArrayHasKey('driver', $features[$key]);
            self::assertIsBool($features[$key]['enabled']);
            self::assertIsString($features[$key]['driver']);
        }
    }

    public function testProductionConfigDoesNotContainFakeOrStubDrivers(): void
    {
        $featuresPath = dirname(__DIR__, 2) . '/config/features.php';
        $content = (string)file_get_contents($featuresPath);

        self::assertStringNotContainsStringIgnoringCase('fake', $content);
        self::assertStringNotContainsStringIgnoringCase('mock', $content);
        self::assertStringNotContainsStringIgnoringCase('stub', $content);
    }
}
