<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\BootCoordinator;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\DependencyResolver;
use Framework\Engine\ExtensionLifecycleManager;
use Framework\Engine\ExtensionState;
use PHPUnit\Framework\TestCase;

class MockTestSource implements ExtensionSourceInterface
{
    private array $manifests;

    public function __construct(array $manifests)
    {
        $this->manifests = $manifests;
    }

    public function discover(): iterable
    {
        return $this->manifests;
    }

    public function getFingerprint(): string
    {
        return 'test-fingerprint';
    }
}

final class LifecycleConsistencyTest extends TestCase
{
    public function testActivateAndDeactivateTransitionsState(): void
    {
        $manifestA = new ExtensionManifest(
            'ext_a',
            ExtensionType::PLUGIN,
            '1.0.0',
            '1.0',
            'Tests\\Contract\\SampleNativeProvider'
        );

        $stateStore = new FileExtensionStateStore(null, ['ext_a']);
        $coordinator = new BootCoordinator($stateStore);
        $coordinator->addSource(new MockTestSource([$manifestA]));

        $aggregator = new ContributionAggregator();
        $manager = new ExtensionLifecycleManager($coordinator, $stateStore, new DependencyResolver(), $aggregator);

        self::assertSame(ExtensionState::ACTIVE, $manager->getState('ext_a'));
        self::assertTrue($manager->isExtensionActive('ext_a'));

        $manager->deactivate('ext_a');
        self::assertSame(ExtensionState::DISABLED, $manager->getState('ext_a'));
        self::assertFalse($manager->isExtensionActive('ext_a'));

        $manager->activate('ext_a');
        self::assertSame(ExtensionState::ACTIVE, $manager->getState('ext_a'));
        self::assertTrue($manager->isExtensionActive('ext_a'));
    }

    public function testCascadeDeactivationDeactivatesDependents(): void
    {
        $manifestBase = new ExtensionManifest(
            'base_ext',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'Tests\\Contract\\SampleNativeProvider'
        );

        $manifestDependent = new ExtensionManifest(
            'dependent_ext',
            ExtensionType::PLUGIN,
            '1.0.0',
            '1.0',
            'Tests\\Contract\\SampleNativeProvider',
            ['required' => ['base_ext']]
        );

        $stateStore = new FileExtensionStateStore(null, ['base_ext', 'dependent_ext']);
        $coordinator = new BootCoordinator($stateStore);
        $coordinator->addSource(new MockTestSource([$manifestBase, $manifestDependent]));

        $manager = new ExtensionLifecycleManager($coordinator, $stateStore);

        $this->expectException(\RuntimeException::class);
        $manager->deactivate('base_ext', false);
    }

    public function testCascadeDeactivationSucceedsWhenRequested(): void
    {
        $manifestBase = new ExtensionManifest(
            'base_ext',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'Tests\\Contract\\SampleNativeProvider'
        );

        $manifestDependent = new ExtensionManifest(
            'dependent_ext',
            ExtensionType::PLUGIN,
            '1.0.0',
            '1.0',
            'Tests\\Contract\\SampleNativeProvider',
            ['required' => ['base_ext']]
        );

        $stateStore = new FileExtensionStateStore(null, ['base_ext', 'dependent_ext']);
        $coordinator = new BootCoordinator($stateStore);
        $coordinator->addSource(new MockTestSource([$manifestBase, $manifestDependent]));

        $manager = new ExtensionLifecycleManager($coordinator, $stateStore);

        $manager->deactivate('base_ext', true);

        self::assertFalse($manager->isExtensionActive('base_ext'));
        self::assertFalse($manager->isExtensionActive('dependent_ext'));
    }
}
