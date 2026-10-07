<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class HealthCheckInstaller implements ContributionInstallerInterface
{
    private array $installedHealthChecks = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedHealthChecks[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedHealthChecks[$extensionId]);
    }

    public function getInstalledHealthChecks(): array
    {
        return $this->installedHealthChecks;
    }
}
