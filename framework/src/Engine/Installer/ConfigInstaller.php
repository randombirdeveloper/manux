<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Contracts\ConfigInterface;
use Framework\Contracts\Extension\ContributionInstallerInterface;

final class ConfigInstaller implements ContributionInstallerInterface
{
    private ?ConfigInterface $config;
    private array $installedConfigs = [];

    public function __construct(?ConfigInterface $config = null)
    {
        $this->config = $config;
    }

    public function install(string $extensionId, array $contributions): void
    {
        $this->installedConfigs[$extensionId] = $contributions;
        if ($this->config !== null && !empty($contributions)) {
            $this->config->set('extensions.' . $extensionId, $contributions);
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedConfigs[$extensionId]);
    }

    public function getInstalledConfigs(): array
    {
        return $this->installedConfigs;
    }
}
