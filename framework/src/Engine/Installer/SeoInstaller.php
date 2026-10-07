<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class SeoInstaller implements ContributionInstallerInterface
{
    private array $installedSeoContributors = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSeoContributors[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSeoContributors[$extensionId]);
    }

    public function getInstalledSeoContributors(): array
    {
        return $this->installedSeoContributors;
    }
}
