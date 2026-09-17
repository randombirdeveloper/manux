<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class ViewInstaller implements ContributionInstallerInterface
{
    private array $installedViews = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedViews[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedViews[$extensionId]);
    }

    public function getInstalledViews(): array
    {
        return $this->installedViews;
    }
}
