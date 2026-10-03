<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Plugins\Exceptions\PluginCapabilityException;

final class CapabilityEnforcer
{
    public function checkCapability(PluginManifest $manifest, PluginCapability $requiredCapability): void
    {
        if (!$manifest->hasCapability($requiredCapability)) {
            throw PluginCapabilityException::missing($manifest->getId(), $requiredCapability->value);
        }
    }

    public function canPerform(PluginManifest $manifest, PluginCapability $requiredCapability): bool
    {
        return $manifest->hasCapability($requiredCapability);
    }

    public function assertDatabaseAccess(PluginManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::DATABASE);
    }

    public function assertAdminRoutesAccess(PluginManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::ADMIN_ROUTES);
    }

    public function assertQueueAccess(PluginManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::QUEUE);
    }

    public function assertFilesystemAccess(PluginManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::FILESYSTEM);
    }

    public function assertNetworkAccess(PluginManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::NETWORK);
    }
}
