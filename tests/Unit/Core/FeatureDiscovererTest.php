<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Features\FeatureDiscoverer;
use App\Core\Features\FeatureRegistry;
use PHPUnit\Framework\TestCase;

final class FeatureDiscovererTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FeatureRegistry::getDefaultInstance()->reset();
    }

    protected function tearDown(): void
    {
        FeatureRegistry::getDefaultInstance()->reset();
        parent::tearDown();
    }

    public function testFeatureDiscovererDiscoversModulesAndPlugins(): void
    {
        $registry = new FeatureRegistry();
        $discoverer = FeatureDiscoverer::getInstance();

        $discoverer->discover($registry);

        self::assertTrue($registry->hasManifest('forum'));
        self::assertTrue($registry->hasManifest('identity_access'));
        self::assertTrue($registry->hasManifest('engagement'));
        self::assertGreaterThanOrEqual(8, count($registry->getManifests()));
    }

    public function testFeatureRegistryAutoDiscoversWhenManifestsRequested(): void
    {
        $registry = new FeatureRegistry();
        self::assertFalse($registry->hasManifest('non_existent_feature_12345'));
        self::assertTrue($registry->hasManifest('forum'));
        self::assertNotNull($registry->getManifest('forum'));
    }
}
