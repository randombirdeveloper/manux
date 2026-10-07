<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;

final class ExtensionFeatureAvailability implements ExtensionFeatureAvailabilityInterface
{
    private array $activeMap = [];
    private array $activeIds = [];

    public function __construct(CompiledRuntimeSnapshot|ExtensionRuntimeSnapshot|array $snapshotOrActiveIds = [])
    {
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
        if (class_exists(\App\Plugins\PluginManager::class)) {
            $pluginManager = \App\Plugins\PluginManager::getStaticInstance();
            if ($pluginManager instanceof \App\Plugins\PluginManager && $pluginManager->getPlugin($extensionId) !== null) {
                return $pluginManager->isAttached($extensionId);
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
