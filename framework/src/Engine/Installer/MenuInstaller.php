<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class MenuInstaller implements ContributionInstallerInterface
{
    private array $installedMenus = [];
    private mixed $installHook;
    private mixed $uninstallHook;

    public function __construct(?callable $installHook = null, ?callable $uninstallHook = null)
    {
        $this->installHook = $installHook;
        $this->uninstallHook = $uninstallHook;
    }

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedMenus[$extensionId] = $contributions;
        if (is_callable($this->installHook)) {
            ($this->installHook)($extensionId, $contributions);
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedMenus[$extensionId]);
        if (is_callable($this->uninstallHook)) {
            ($this->uninstallHook)($extensionId);
        }
    }

    public function getInstalledMenus(): array
    {
        return $this->installedMenus;
    }
}
