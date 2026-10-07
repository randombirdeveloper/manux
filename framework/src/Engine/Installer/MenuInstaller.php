<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class MenuInstaller implements ContributionInstallerInterface
{
    private array $installedMenus = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedMenus[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedMenus[$extensionId]);
    }

    public function getInstalledMenus(): array
    {
        return $this->installedMenus;
    }
}
