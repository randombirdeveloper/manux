<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\View\ViewRegistry;
use App\Core\View\ViewSource;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\ViewContribution;

final class AppViewInstaller implements ContributionInstallerInterface
{
    public function __construct(private readonly ViewRegistry $registry)
    {
    }

    public function install(string $extensionId, array $contributions): void
    {
        foreach ($contributions as $contribution) {
            if ($contribution instanceof ViewSource) {
                $this->registry->registerSource($contribution);
                continue;
            }
            if ($contribution instanceof ViewContribution) {
                $this->registry->registerSource(new ViewSource(
                    $extensionId,
                    $contribution->getNamespace(),
                    $contribution->getPath()
                ));
            }
        }
    }

    public function uninstall(string $extensionId): void
    {
        $this->registry->unregisterPlugin($extensionId);
    }
}
