<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ContributionInstallerInterface
{
    public function install(string $extensionId, array $contributions): void;

    public function uninstall(string $extensionId): void;
}
