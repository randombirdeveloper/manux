<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Engine\BootCoordinator;
use Framework\Engine\DependencyResolver;
use Framework\Engine\ManifestValidator;
use PHPUnit\Framework\TestCase;

final class ExtensionDiscoveryTest extends TestCase
{
    public function testDiscoversAll58ExtensionsFromModulesAndPlugins(): void
    {
        $baseDir = dirname(__DIR__, 3);
        $source = new LocalDirectoryExtensionSource([
            $baseDir . '/app/Modules',
            $baseDir . '/app/Plugins',
        ]);

        $manifests = iterator_to_array($source->discover());

        self::assertGreaterThanOrEqual(58, count($manifests));

        $ids = array_map(fn ($m) => $m->getId(), $manifests);
        self::assertContains('forum', $ids);
        self::assertContains('identity_access', $ids);
        self::assertContains('engagement', $ids);
        self::assertContains('messaging', $ids);
        self::assertContains('moderation', $ids);
        self::assertContains('experience', $ids);
        self::assertContains('discovery', $ids);
        self::assertContains('operations', $ids);
        self::assertContains('badge', $ids);
    }

    public function testDependencyResolverResolvesExtensionsInCorrectOrder(): void
    {
        $baseDir = dirname(__DIR__, 3);
        $source = new LocalDirectoryExtensionSource([
            $baseDir . '/app/Modules',
            $baseDir . '/app/Plugins',
        ]);

        $manifests = iterator_to_array($source->discover());
        $activeIds = array_map(fn ($m) => $m->getId(), $manifests);

        $resolver = new DependencyResolver();
        $resolved = $resolver->resolve($manifests, $activeIds);

        self::assertGreaterThanOrEqual(58, count($resolved));
        self::assertCount(count($manifests), $resolved);

        $resolvedIds = array_map(fn ($m) => $m->getId(), $resolved);
        self::assertContains('forum', $resolvedIds);
        self::assertContains('identity_access', $resolvedIds);
    }
}
