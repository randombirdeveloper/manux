<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class CommandInstaller implements ContributionInstallerInterface
{
    private array $installedCommands = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedCommands[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedCommands[$extensionId]);
    }

    public function getInstalledCommands(): array
    {
        return $this->installedCommands;
    }
}
