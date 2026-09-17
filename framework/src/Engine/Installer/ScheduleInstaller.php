<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class ScheduleInstaller implements ContributionInstallerInterface
{
    private array $installedSchedules = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSchedules[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSchedules[$extensionId]);
    }

    public function getInstalledSchedules(): array
    {
        return $this->installedSchedules;
    }
}
