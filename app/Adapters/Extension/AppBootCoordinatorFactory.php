<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\Container;
use App\Core\Path;
use App\Database\Connection;
use Framework\Adapter\State\DatabaseExtensionStateStore;
use Framework\Adapter\State\InMemoryExtensionStateStore;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\RouterInterface;
use Framework\Engine\BootCoordinator;
use Framework\Engine\BootPlanService;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\ManifestDiscoveryService;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\SnapshotCacheService;
use PDO;
use RuntimeException;

final class AppBootCoordinatorFactory
{
    private string $basePath;

    public function __construct(?string $basePath = null)
    {
        $this->basePath = $basePath ?? Path::base();
    }

    public function createCoordinator(
        Container $container,
        ?RouterInterface $router = null,
        ?ExtensionStateRepositoryInterface $stateRepository = null,
        ?ExtensionScope $scope = null,
        ?array $sourceDirs = null
    ): BootCoordinator {
        $repository = $stateRepository ?? $this->resolveStateRepository($container);
        if (!$container->hasBindingOrInstance(ExtensionStateRepositoryInterface::class)) {
            $container->instance(ExtensionStateRepositoryInterface::class, $repository);
        }

        $hydrator = new ManifestHydrator();
        $sourceFactory = new ExtensionSourceFactory($this->basePath, $hydrator);
        $sources = $sourceFactory->createSources($sourceDirs);

        $discoveryService = new ManifestDiscoveryService($sources);
        $planService = new BootPlanService();
        $cacheService = new SnapshotCacheService($this->basePath . '/storage/framework/cache/extension-runtime-snapshot.php', $hydrator);
        $aggregator = new ContributionAggregator();
        $providerFactory = new AppProviderFactory();

        $installerRegistryFactory = new AppInstallerRegistryFactory();
        $installerRegistry = $installerRegistryFactory->createRegistry($container, $router);

        $coordinator = new BootCoordinator(
            $repository,
            $discoveryService,
            $planService,
            $cacheService,
            $aggregator,
            $providerFactory,
            $installerRegistry,
            $scope ?? ExtensionScope::global()
        );
        $coordinator->setFaultObserver(static function (string $extId, string $phase, \Throwable $e): void {
            \App\Core\Isolation\CoreIsolationBoundary::recordFault(
                \App\Enums\IsolationLayer::Core,
                $extId,
                'boot.' . $phase,
                $e,
                false
            );
            \App\Core\Isolation\CoreIsolationBoundary::quarantine($extId, $e->getMessage(), \App\Enums\IsolationLayer::Core);
        });

        return $coordinator;
    }

    private function resolveStateRepository(Container $container): ExtensionStateRepositoryInterface
    {
        if ($container->hasBindingOrInstance(ExtensionStateRepositoryInterface::class)) {
            $repo = $container->get(ExtensionStateRepositoryInterface::class);
            if ($repo instanceof ExtensionStateRepositoryInterface) {
                return $repo;
            }
        }

        $appEnv = (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
        if ($appEnv === 'testing') {
            return new InMemoryExtensionStateStore();
        }

        if ($container->hasBindingOrInstance(PDO::class)) {
            $pdo = $container->get(PDO::class);
            if ($pdo instanceof PDO) {
                return new DatabaseExtensionStateStore($pdo);
            }
        }

        if ($container->hasBindingOrInstance(Connection::class)) {
            $conn = $container->get(Connection::class);
            if ($conn instanceof Connection) {
                $pdo = $conn->getPdo();
                if ($pdo instanceof PDO) {
                    return new DatabaseExtensionStateStore($pdo);
                }
            }
        }

        try {
            $conn = Connection::getSharedInstance() ?? new Connection();
            if (Connection::getSharedInstance() === null) {
                Connection::setSharedInstance($conn);
            }
            $pdo = $conn->getPdo();
            if ($pdo instanceof PDO) {
                return new DatabaseExtensionStateStore($pdo);
            }
        } catch (\Throwable $e) {
            if ($appEnv !== 'production') {
                return new InMemoryExtensionStateStore();
            }
            throw new RuntimeException('DatabaseExtensionStateStore cannot be resolved: database authority is required in production.', 0, $e);
        }

        if ($appEnv !== 'production') {
            return new InMemoryExtensionStateStore();
        }

        throw new RuntimeException('DatabaseExtensionStateStore cannot be resolved: database authority is required in production.');
    }
}
