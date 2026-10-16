<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Closure;
use Framework\Contracts\Extension\ContributionInstallerInterface;

final class ScheduleInstaller implements ContributionInstallerInterface
{
    private array $installedSchedules = [];
    private ?Closure $installHook;
    private ?Closure $uninstallHook;

    public function __construct(?callable $installHook = null, ?callable $uninstallHook = null)
    {
        $this->installHook = $installHook !== null ? Closure::fromCallable($installHook) : null;
        $this->uninstallHook = $uninstallHook !== null ? Closure::fromCallable($uninstallHook) : null;
    }

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedSchedules[$extensionId] = $contributions;
        if ($this->installHook !== null) {
            ($this->installHook)($extensionId, $contributions);
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedSchedules[$extensionId]);
        if ($this->uninstallHook !== null) {
            ($this->uninstallHook)($extensionId);
        }
    }

    public function getInstalledSchedules(): array
    {
        return $this->installedSchedules;
    }
}
