<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class SitemapInstaller implements ContributionInstallerInterface
{
    private array $installedSitemapContributors = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSitemapContributors[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSitemapContributors[$extensionId]);
    }

    public function getInstalledSitemapContributors(): array
    {
        return $this->installedSitemapContributors;
    }
}
