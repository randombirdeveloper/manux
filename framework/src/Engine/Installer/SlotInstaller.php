<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class SlotInstaller implements ContributionInstallerInterface
{
    private array $installedSlots = [];

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSlots[$extensionId] = $contributions;
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSlots[$extensionId]);
    }

    public function getInstalledSlots(): array
    {
        return $this->installedSlots;
    }
}
