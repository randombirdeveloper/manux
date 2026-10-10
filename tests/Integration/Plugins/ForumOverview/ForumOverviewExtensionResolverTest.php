<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\ForumOverview;

use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Engine\ExtensionStateResolver;
use Framework\Engine\ManifestHydrator;
use PHPUnit\Framework\TestCase;

final class ForumOverviewExtensionResolverTest extends TestCase
{
    private string $extensionJsonPath;

    protected function setUp(): void
    {
        $this->extensionJsonPath = dirname(__DIR__, 4) . '/app/Plugins/ForumOverviewPlugin/extension.json';
    }

    public function testExtensionJsonHasDefaultActivationMode(): void
    {
        self::assertFileExists($this->extensionJsonPath);
        $json = json_decode((string)file_get_contents($this->extensionJsonPath), true);
        self::assertIsArray($json);
        self::assertSame('default', $json['activation']['mode'] ?? null);
    }

    public function testOverviewIsActiveByDefaultWhenNoOverrideExists(): void
    {
        $hydrator = new ManifestHydrator();
        $manifest = $hydrator->hydrate((array)json_decode((string)file_get_contents($this->extensionJsonPath), true));

        $stateRepo = new class () implements ExtensionStateRepositoryInterface {
            public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
            {
                $scopeObj = is_string($scope) ? new ExtensionScope($scope) : $scope;
                return new ExtensionStateSnapshot($scopeObj, 1, [], [], '', time());
            }

            public function commit(ExtensionScope|string $scope, int|array $expectedRevision, array|int $overrides): bool|ExtensionStateSnapshot
            {
                return true;
            }
        };

        $resolver = new ExtensionStateResolver($stateRepo);
        $snapshot = $resolver->resolve([$manifest]);

        self::assertContains('forum_overview', $snapshot->getActiveIds());
    }

    public function testOverviewIsInactiveWhenExplicitlyDisabledInDatabase(): void
    {
        $hydrator = new ManifestHydrator();
        $manifest = $hydrator->hydrate((array)json_decode((string)file_get_contents($this->extensionJsonPath), true));

        $stateRepo = new class () implements ExtensionStateRepositoryInterface {
            public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
            {
                $scopeObj = is_string($scope) ? new ExtensionScope($scope) : $scope;
                return new ExtensionStateSnapshot($scopeObj, 1, ['forum_overview' => false], [], '', time());
            }

            public function commit(ExtensionScope|string $scope, int|array $expectedRevision, array|int $overrides): bool|ExtensionStateSnapshot
            {
                return true;
            }
        };

        $resolver = new ExtensionStateResolver($stateRepo);
        $snapshot = $resolver->resolve([$manifest]);

        self::assertNotContains('forum_overview', $snapshot->getActiveIds());
    }

    public function testOverviewIsActiveWhenExplicitlyEnabledInDatabase(): void
    {
        $hydrator = new ManifestHydrator();
        $manifest = $hydrator->hydrate((array)json_decode((string)file_get_contents($this->extensionJsonPath), true));

        $stateRepo = new class () implements ExtensionStateRepositoryInterface {
            public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
            {
                $scopeObj = is_string($scope) ? new ExtensionScope($scope) : $scope;
                return new ExtensionStateSnapshot($scopeObj, 1, ['forum_overview' => true], [], '', time());
            }

            public function commit(ExtensionScope|string $scope, int|array $expectedRevision, array|int $overrides): bool|ExtensionStateSnapshot
            {
                return true;
            }
        };

        $resolver = new ExtensionStateResolver($stateRepo);
        $snapshot = $resolver->resolve([$manifest]);

        self::assertContains('forum_overview', $snapshot->getActiveIds());
    }
}
