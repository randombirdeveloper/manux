<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\Features\FeatureAvailabilityInterface;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;

final class ExtensionFeatureAvailability implements ExtensionFeatureAvailabilityInterface, FeatureAvailabilityInterface
{
    private array $activeMap = [];
    private array $activeIds = [];

    public function __construct(
        CompiledRuntimeSnapshot|ExtensionRuntimeSnapshot|array $snapshotOrActiveIds = [],
        private ?\Framework\Contracts\Extension\ExtensionStateRepositoryInterface $stateRepo = null
    ) {
        if ($snapshotOrActiveIds instanceof CompiledRuntimeSnapshot) {
            $ids = $snapshotOrActiveIds->getActiveExtensionIds();
        } elseif ($snapshotOrActiveIds instanceof ExtensionRuntimeSnapshot) {
            $ids = $snapshotOrActiveIds->getActiveIds();
        } else {
            $ids = $snapshotOrActiveIds;
        }

        $this->activeIds = array_values(array_unique(array_map('strval', $ids)));
        foreach ($this->activeIds as $id) {
            $this->activeMap[$id] = true;
            $this->activeMap[strtolower($id)] = true;
            $this->activeMap[str_replace('_', '', strtolower($id))] = true;
        }
    }

    public function isExtensionActive(string $extensionId): bool
    {
        $repo = $this->stateRepo;
        if ($repo === null) {
            $container = \App\Core\Container::getInstance();
            if ($container !== null && $container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)) {
                $resolved = $container->get(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class);
                if ($resolved instanceof \Framework\Contracts\Extension\ExtensionStateRepositoryInterface) {
                    $repo = $resolved;
                }
            }
        }

        if ($repo instanceof \Framework\Contracts\Extension\ExtensionStateRepositoryInterface) {
            try {
                $snapshot = $repo->read(\Framework\Contracts\Extension\ExtensionScope::global());
                $overrides = $snapshot->getOverrides();
                $candidates = [
                    $extensionId,
                    strtolower($extensionId),
                    str_replace('-', '_', strtolower($extensionId)),
                ];
                foreach ($candidates as $cand) {
                    if (array_key_exists($cand, $overrides)) {
                        return (bool)$overrides[$cand];
                    }
                }
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return isset($this->activeMap[$extensionId])
            || isset($this->activeMap[strtolower($extensionId)])
            || isset($this->activeMap[str_replace('_', '', strtolower($extensionId))]);
    }

    public function isFeatureActive(string $id): bool
    {
        return $this->isExtensionActive($id);
    }

    public function hasCapability(string $capability): bool
    {
        return $this->isExtensionActive($capability);
    }

    public function getActiveExtensionIds(): array
    {
        return $this->activeIds;
    }

    public function getActiveCapabilities(): array
    {
        return $this->activeIds;
    }
}
