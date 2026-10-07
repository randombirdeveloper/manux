<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;

final class BootPlanService
{
    private DependencyResolver $resolver;

    public function __construct(?DependencyResolver $resolver = null)
    {
        $this->resolver = $resolver ?? new DependencyResolver();
    }

    public function createPlan(array $discoveredManifests, array $activeExtensionIds): array
    {
        $alwaysActiveIds = [];
        foreach ($discoveredManifests as $id => $manifest) {
            if ($manifest instanceof ExtensionManifest && $manifest->getActivationMode() === 'always') {
                $alwaysActiveIds[] = (string)$id;
            }
        }

        $allTargetIds = array_values(array_unique(array_merge($alwaysActiveIds, $activeExtensionIds)));

        return $this->resolver->resolve($discoveredManifests, $allTargetIds);
    }

    public function getAlwaysActiveManifests(array $discoveredManifests): array
    {
        $always = [];
        foreach ($discoveredManifests as $id => $manifest) {
            if ($manifest instanceof ExtensionManifest && $manifest->getActivationMode() === 'always') {
                $always[(string)$id] = $manifest;
            }
        }
        return $this->resolver->resolve($always, array_keys($always));
    }
}
