<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Adapters\Extension\AppBootCoordinatorFactory;
use App\Adapters\Extension\AppInstallerRegistryFactory;
use App\Core\Container;
use App\Core\Path;
use App\Http\Router;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\RouterInterface;
use Framework\Engine\BootCoordinator;
use Framework\Engine\Installer\ContributionInstallerRegistry;

final class AppBootCoordinator
{
    private BootCoordinator $coordinator;
    private ContributionInstallerRegistry $installerRegistry;

    public function __construct(
        ?string $rootDir = null,
        ?array $sourceDirs = null,
        ?ExtensionStateRepositoryInterface $stateRepository = null,
        ?ExtensionScope $scope = null,
        ?Container $container = null,
        ?RouterInterface $router = null
    ) {
        $baseDir = $rootDir ?? Path::base();
        $targetContainer = $container ?? Container::getInstance();
        $targetScope = $scope ?? ExtensionScope::global();

        $factory = new AppBootCoordinatorFactory($baseDir);
        $this->coordinator = $factory->createCoordinator($targetContainer, $router, $stateRepository, $targetScope, $sourceDirs);
        $this->installerRegistry = $this->coordinator->getInstallerRegistry() ?? (new AppInstallerRegistryFactory())->createRegistry($targetContainer, $router);
    }

    public function getCoordinator(): BootCoordinator
    {
        return $this->coordinator;
    }

    public function getInstallerRegistry(): ContributionInstallerRegistry
    {
        return $this->installerRegistry;
    }

    public function boot(Container $container, ?Router $router = null): ExtensionRuntimeSnapshot
    {
        return $this->coordinator->boot($container);
    }
}
