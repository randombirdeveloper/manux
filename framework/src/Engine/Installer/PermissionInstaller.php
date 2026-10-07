<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\Extension\ContributionInstallerInterface;

final class PermissionInstaller implements ContributionInstallerInterface
{
    private array $installedPermissions = [];
    private static mixed $installHook = null;
    private static mixed $uninstallHook = null;

    public static function setHooks(?callable $installHook, ?callable $uninstallHook = null): void
    {
        self::$installHook = $installHook;
        self::$uninstallHook = $uninstallHook;
    }

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedPermissions[$extensionId] = $contributions;

        if (is_callable(self::$installHook)) {
            (self::$installHook)($extensionId, $contributions);
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedPermissions[$extensionId]);

        if (is_callable(self::$uninstallHook)) {
            (self::$uninstallHook)($extensionId);
        }
    }

    public function getInstalledPermissions(): array
    {
        return $this->installedPermissions;
    }
}
