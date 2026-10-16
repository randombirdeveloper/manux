<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use Framework\Contracts\ServiceBinderInterface;
use Framework\Engine\Installer\ContributionInstallerRegistry;
use Framework\Engine\Installer\MiddlewareSorter;
use Psr\Container\ContainerInterface;

final class BootCoordinator
{
    private ManifestDiscoveryService $discoveryService;
    private BootPlanService $planService;
    private ExtensionStateResolver $stateResolver;
    private SnapshotCacheService $cacheService;
    private ContributionAggregator $aggregator;
    private ExtensionProviderRegistrar $providerRegistrar;
    private ?ContributionInstallerRegistry $installerRegistry = null;
    private ?ExtensionRuntimeSnapshot $currentSnapshot = null;
    private ?CompiledRuntimeSnapshot $currentCompiledSnapshot = null;
    private array $discoveredManifests = [];
    private array $bootedProviders = [];
    private ExtensionScope $scope;
    private MiddlewareSorter $middlewareSorter;

    public function __construct(
        ExtensionStateRepositoryInterface|ExtensionStateStoreInterface $stateRepository,
        ?ManifestDiscoveryService $discoveryService = null,
        ?BootPlanService $planService = null,
        ?SnapshotCacheService $cacheService = null,
        ContributionAggregator|ProviderFactoryInterface|null $aggregator = null,
        ProviderFactoryInterface|ContributionAggregator|null $providerFactory = null,
        ?ContributionInstallerRegistry $installerRegistry = null,
        ?ExtensionScope $scope = null
    ) {
        $actualAggregator = null;
        $actualProviderFactory = null;
        if ($aggregator instanceof ContributionAggregator) {
            $actualAggregator = $aggregator;
        } elseif ($aggregator instanceof ProviderFactoryInterface) {
            $actualProviderFactory = $aggregator;
        }
        if ($providerFactory instanceof ProviderFactoryInterface) {
            $actualProviderFactory = $providerFactory;
        } elseif ($providerFactory instanceof ContributionAggregator) {
            $actualAggregator = $providerFactory;
        }

        $this->discoveryService = $discoveryService ?? new ManifestDiscoveryService();
        $this->planService = $planService ?? new BootPlanService();
        $this->stateResolver = new ExtensionStateResolver($stateRepository);
        $this->cacheService = $cacheService ?? new SnapshotCacheService();
        $this->aggregator = $actualAggregator ?? new ContributionAggregator();
        $this->providerRegistrar = new ExtensionProviderRegistrar($actualProviderFactory);
        $this->installerRegistry = $installerRegistry;
        $this->scope = $scope ?? ExtensionScope::global();
        $this->middlewareSorter = new MiddlewareSorter();
    }

    public function addSource(ExtensionSourceInterface $source): self
    {
        $this->discoveryService->addSource($source);
        return $this;
    }

    public function setScope(ExtensionScope $scope): self
    {
        $this->scope = $scope;
        return $this;
    }

    public function getScope(): ExtensionScope
    {
        return $this->scope;
    }

    public function setProviderFactory(ProviderFactoryInterface $providerFactory): self
    {
        $this->providerRegistrar->setProviderFactory($providerFactory);
        return $this;
    }

    public function getProviderFactory(): ProviderFactoryInterface
    {
        return $this->providerRegistrar->getProviderFactory();
    }

    public function setInstallerRegistry(ContributionInstallerRegistry $installerRegistry): self
    {
        $this->installerRegistry = $installerRegistry;
        return $this;
    }

    public function getInstallerRegistry(): ?ContributionInstallerRegistry
    {
        return $this->installerRegistry;
    }

    public function discover(): array
    {
        $this->discoveredManifests = $this->discoveryService->discover();
        return $this->discoveredManifests;
    }

    public function boot(ContainerInterface $container): ExtensionRuntimeSnapshot
    {
        $this->discover();

        $alwaysManifests = $this->planService->getAlwaysActiveManifests($this->discoveredManifests);
        foreach ($alwaysManifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $this->providerRegistrar->registerManifest($manifest, $container);
            }
        }

        $stateSnapshot = $this->stateResolver->resolve($this->discoveredManifests, $this->scope);
        $activeIds = $stateSnapshot->getActiveIds();
        $sortedManifests = $this->planService->createPlan($this->discoveredManifests, $activeIds);

        foreach ($sortedManifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $this->providerRegistrar->registerManifest($manifest, $container);
            }
        }

        $this->aggregator->reset();
        $instantiated = $this->providerRegistrar->getInstantiatedProviders();
        foreach ($sortedManifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $this->aggregator->collectManifest($manifest);
                $provider = $instantiated[$manifest->getId()] ?? null;
                if ($provider instanceof ExtensionProviderInterface) {
                    $this->aggregator->collect($manifest->getId(), $provider);
                }
            }
        }

        $activeIdsList = [];
        $manifestMap = [];
        foreach ($sortedManifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $activeIdsList[] = $manifest->getId();
                $manifestMap[$manifest->getId()] = $manifest;
            }
        }

        if ($this->installerRegistry !== null) {
            $this->installerRegistry->installFromAggregator($this->aggregator, $activeIdsList);
        }

        foreach ($sortedManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            $extId = $manifest->getId();
            if (isset($this->bootedProviders[$extId])) {
                continue;
            }
            $provider = $instantiated[$extId] ?? null;
            if ($provider instanceof ExtensionProviderInterface) {
                $runtimeContext = new ExtensionRuntimeContext(
                    $container,
                    $extId,
                    $manifest->getBasePath(),
                    (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'),
                    (bool)($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: false)
                );
                $provider->boot($runtimeContext);
                $this->bootedProviders[$extId] = true;
            }
        }

        $fingerprint = $this->computeCatalogFingerprint($this->discoveredManifests, $stateSnapshot->getRevision());

        $this->currentSnapshot = new ExtensionRuntimeSnapshot(
            $stateSnapshot->getRevision(),
            $activeIdsList,
            $sortedManifests,
            time(),
            $fingerprint,
            $this->scope
        );

        $sortedMiddlewares = $this->middlewareSorter->sort($this->aggregator->getAllMiddlewares());

        $this->currentCompiledSnapshot = new CompiledRuntimeSnapshot(
            $stateSnapshot->getRevision(),
            $activeIdsList,
            $manifestMap,
            $this->aggregator->buildCatalog(),
            $this->aggregator->getRoutes(),
            $sortedMiddlewares,
            $this->aggregator->getViews(),
            $this->aggregator->getTranslations(),
            $this->aggregator->getAssets(),
            $this->aggregator->getCommands(),
            $this->aggregator->getListeners(),
            $this->aggregator->getSeo(),
            $this->aggregator->getSitemaps(),
            [],
            $fingerprint,
            time(),
            $this->scope
        );

        if ($container instanceof ServiceBinderInterface) {
            $container->instance(ExtensionRuntimeSnapshot::class, $this->currentSnapshot);
            $container->instance(CompiledRuntimeSnapshot::class, $this->currentCompiledSnapshot);
            $container->instance(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class, $this->currentCompiledSnapshot);
            $container->instance(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class, $this->currentCompiledSnapshot);
            $container->instance(ExtensionSnapshot::class, new ExtensionSnapshot($this->currentSnapshot->getRevision(), $this->currentSnapshot->getActiveIds(), $this->currentSnapshot->getManifests()));
            $container->instance(ContributionAggregator::class, $this->aggregator);
            if ($this->installerRegistry !== null) {
                $container->instance(ContributionInstallerRegistry::class, $this->installerRegistry);
            }
        }

        $appRelease = (string)($_ENV['APP_RELEASE'] ?? getenv('APP_RELEASE') ?: '1.0.0');
        try {
            if ($this->cacheService->hasValidCache($stateSnapshot->getRevision(), $fingerprint, $this->scope->getKey(), $appRelease)) {
                $cachedSnapshot = $this->cacheService->getCachedSnapshot();
                if ($cachedSnapshot !== null) {
                    $this->currentSnapshot = $cachedSnapshot;
                    if ($container instanceof ServiceBinderInterface) {
                        $container->instance(ExtensionRuntimeSnapshot::class, $this->currentSnapshot);
                    }
                }
            } else {
                $this->cacheService->saveSnapshot($this->currentSnapshot, $fingerprint, $appRelease);
            }
        } catch (\Throwable $e) {
            error_log(sprintf('Extension snapshot cache save failed: %s', $e->getMessage()));
        }

        return $this->currentSnapshot;
    }

    public function getCurrentSnapshot(): ?ExtensionRuntimeSnapshot
    {
        return $this->currentSnapshot;
    }

    public function getCompiledSnapshot(): ?CompiledRuntimeSnapshot
    {
        return $this->currentCompiledSnapshot;
    }

    public function getContributionAggregator(): ContributionAggregator
    {
        return $this->aggregator;
    }

    public function getDiscoveredManifests(): array
    {
        return $this->discoveredManifests;
    }

    private function computeCatalogFingerprint(array $manifests, int $revision): string
    {
        $hashes = [];
        foreach ($manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $hashes[] = $manifest->getId() . ':' . $manifest->getVersion() . ':' . $manifest->getContractVersion();
            }
        }
        sort($hashes);

        return hash('sha256', implode('|', $hashes) . ':' . $revision . ':' . $this->scope->getKey());
    }
}
