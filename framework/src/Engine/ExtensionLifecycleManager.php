<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use RuntimeException;

final class ExtensionLifecycleManager
{
    private BootCoordinator $coordinator;
    private ExtensionStateStoreInterface $stateStore;
    private DependencyResolver $resolver;
    private ?ContributionAggregator $aggregator;
    private ExtensionDependencyGuard $dependencyGuard;

    public function __construct(
        BootCoordinator $coordinator,
        ExtensionStateStoreInterface $stateStore,
        ?DependencyResolver $resolver = null,
        ?ContributionAggregator $aggregator = null,
        ?ExtensionDependencyGuard $dependencyGuard = null
    ) {
        $this->coordinator = $coordinator;
        $this->stateStore = $stateStore;
        $this->resolver = $resolver ?? new DependencyResolver();
        $this->aggregator = $aggregator;
        $this->dependencyGuard = $dependencyGuard ?? new ExtensionDependencyGuard();
    }

    public function activate(string $extensionId): int
    {
        $manifests = $this->coordinator->discover();
        if (!isset($manifests[$extensionId])) {
            throw new RuntimeException('Cannot activate unknown extension: ' . $extensionId);
        }

        $activeIds = $this->stateStore->getActiveExtensionIds();
        $this->dependencyGuard->assertCanAttach($manifests[$extensionId], $activeIds, $manifests);

        if (!in_array($extensionId, $activeIds, true)) {
            $activeIds[] = $extensionId;
        }

        $this->resolver->resolve($manifests, $activeIds);

        return $this->stateStore->activate($extensionId);
    }

    public function deactivate(string $extensionId, bool $cascade = false): int
    {
        $manifests = $this->coordinator->discover();
        $activeIds = $this->stateStore->getActiveExtensionIds();

        $activeManifests = [];
        foreach ($activeIds as $id) {
            if (isset($manifests[$id])) {
                $activeManifests[] = $manifests[$id];
            }
        }

        if ($cascade) {
            $toDeactivate = $this->resolver->calculateDeactivationPlan($extensionId, $activeManifests);
            $lastRevision = $this->stateStore->getRevision();
            foreach ($toDeactivate as $id) {
                $lastRevision = $this->stateStore->deactivate($id);
                if ($this->aggregator !== null) {
                    $this->aggregator->remove($id);
                }
            }
            return $lastRevision;
        }

        $this->dependencyGuard->assertNoAttachedDependents($extensionId, $activeManifests);
        $this->resolver->assertCanDeactivate($extensionId, $activeManifests);

        if ($this->aggregator !== null) {
            $this->aggregator->remove($extensionId);
        }

        return $this->stateStore->deactivate($extensionId);
    }

    public function getState(string $extensionId): ExtensionState
    {
        if ($this->coordinator->isFailed($extensionId)) {
            return ExtensionState::SAFE_MODE;
        }

        $manifests = $this->coordinator->getDiscoveredManifests();
        if (empty($manifests)) {
            $manifests = $this->coordinator->discover();
        }

        if (!isset($manifests[$extensionId])) {
            return ExtensionState::INSTALLED;
        }

        if ($this->stateStore->isExtensionActive($extensionId)) {
            return ExtensionState::ACTIVE;
        }

        return ExtensionState::DISABLED;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return $this->stateStore->isExtensionActive($extensionId);
    }
}
