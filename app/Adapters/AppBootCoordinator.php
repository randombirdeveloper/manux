<?php

declare(strict_types=1);

namespace App\Adapters;

use App\Core\Container;
use App\Http\Router;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Engine\BootCoordinator;
use Framework\Engine\ExtensionSnapshot;
use Framework\Engine\Installer\RouteInstaller;
use Framework\Engine\NativeProviderFactory;

final class AppBootCoordinator
{
    private BootCoordinator $coordinator;
    private AppExtensionStateStore $stateStore;
    private string $rootDir;

    public function __construct(?string $rootDir = null, ?array $sourceDirs = null)
    {
        $this->rootDir = $rootDir ?? \App\Core\Path::base();
        $this->stateStore = new AppExtensionStateStore();

        $providerFactory = new NativeProviderFactory();

        $this->coordinator = new BootCoordinator($this->stateStore, null, null, null, $providerFactory);

        $dirs = $sourceDirs;
        if ($dirs === null && class_exists(\App\Core\Config::class)) {
            $configDirs = \App\Core\Config::get('extensions.directories');
            if (is_array($configDirs)) {
                $dirs = $configDirs;
            }
        }

        $dirs ??= [
            $this->rootDir . '/app/Modules',
            $this->rootDir . '/app/Plugins',
            $this->rootDir . '/plugins',
            $this->rootDir . '/extensions/official',
            $this->rootDir . '/extensions',
        ];

        $this->coordinator->addSource(new LocalDirectoryExtensionSource($dirs));
    }

    public function getCoordinator(): BootCoordinator
    {
        return $this->coordinator;
    }

    public function boot(Container $container, ?Router $router = null): ExtensionSnapshot
    {
        $discovered = $this->coordinator->discover();
        $this->stateStore->setDiscoveredExtensionIds(array_keys($discovered));

        $snapshot = $this->coordinator->boot($container);

        if ($router !== null) {
            $installer = new RouteInstaller($router);
            $aggregator = $this->coordinator->getContributionAggregator();
            foreach ($snapshot->getActiveExtensionIds() as $extId) {
                $extRoutes = $aggregator->getRoutes($extId);
                if (!empty($extRoutes)) {
                    $installer->install($extId, $extRoutes);
                }
            }
        }

        return $snapshot;
    }
}
