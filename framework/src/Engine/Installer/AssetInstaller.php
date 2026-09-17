<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class AssetInstaller implements ContributionInstallerInterface
{
    private array $installedAssets = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedAssets[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedAssets[$extensionId]);
    }

    public function getInstalledAssets(): array
    {
        return $this->installedAssets;
    }
}
