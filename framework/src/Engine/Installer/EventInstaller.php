<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class EventInstaller implements ContributionInstallerInterface
{
    private array $installedListeners = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedListeners[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedListeners[$extensionId]);
    }

    public function getInstalledListeners(): array
    {
        return $this->installedListeners;
    }
}
