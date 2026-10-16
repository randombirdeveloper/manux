<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Plugins\Exceptions\PluginCapabilityException;
use Framework\Contracts\Extension\ExtensionManifest;

final class CapabilityEnforcer
{
    public function checkCapability(ExtensionManifest $manifest, PluginCapability $requiredCapability): void
    {
        if (!$manifest->hasCapability($requiredCapability->value)) {
            throw PluginCapabilityException::missing($manifest->getId(), $requiredCapability->value);
        }
    }

    public function canPerform(ExtensionManifest $manifest, PluginCapability $requiredCapability): bool
    {
        return $manifest->hasCapability($requiredCapability->value);
    }

    public function assertDatabaseAccess(ExtensionManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::DATABASE);
    }

    public function assertAdminRoutesAccess(ExtensionManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::ADMIN_ROUTES);
    }

    public function assertQueueAccess(ExtensionManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::QUEUE);
    }

    public function assertFilesystemAccess(ExtensionManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::FILESYSTEM);
    }

    public function assertNetworkAccess(ExtensionManifest $manifest): void
    {
        $this->checkCapability($manifest, PluginCapability::NETWORK);
    }
}
