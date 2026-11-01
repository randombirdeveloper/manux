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
    private array $faultedExtensions = [];
    private ?\Closure $faultObserver = null;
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

    public function setFaultObserver(?\Closure $observer): self { $this->faultObserver = $observer; return $this; }
    public function getFaultedExtensions(): array { return $this->faultedExtensions; }
    public function addSource(ExtensionSourceInterface $source): self { $this->discoveryService->addSource($source); return $this; }
    public function setScope(ExtensionScope $scope): self { $this->scope = $scope; return $this; }
    public function getScope(): ExtensionScope { return $this->scope; }
    public function setProviderFactory(ProviderFactoryInterface $providerFactory): self { $this->providerRegistrar->setProviderFactory($providerFactory); return $this; }
    public function getProviderFactory(): ProviderFactoryInterface { return $this->providerRegistrar->getProviderFactory(); }
    public function setInstallerRegistry(ContributionInstallerRegistry $installerRegistry): self { $this->installerRegistry = $installerRegistry; return $this; }
    public function getInstallerRegistry(): ?ContributionInstallerRegistry { return $this->installerRegistry; }
    public function discover(): array { return $this->discoveredManifests = $this->discoveryService->discover(); }

    public function boot(ContainerInterface $container): ExtensionRuntimeSnapshot
    {
        $this->faultedExtensions = [];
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
        if ($container instanceof ServiceBinderInterface) {
            $container->instance(ExtensionRuntimeSnapshot::class, new ExtensionRuntimeSnapshot($stateSnapshot->getRevision(), $activeIds, $sortedManifests, time(), '', $this->scope));
        }

        $healthyManifests = [];
        foreach ($sortedManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            if ($this->runIsolatedManifestPhase($manifest, 'register', fn () => $this->providerRegistrar->registerManifest($manifest, $container))) {
                $healthyManifests[] = $manifest;
            }
        }

        $this->aggregator->reset();
        $instantiated = $this->providerRegistrar->getInstantiatedProviders();
        $collectedManifests = [];
        foreach ($healthyManifests as $manifest) {
            $extId = $manifest->getId();
            $ok = $this->runIsolatedManifestPhase($manifest, 'collect', function () use ($manifest, $instantiated, $extId): void {
                $provider = $instantiated[$extId] ?? null;
                if ($provider instanceof ExtensionProviderInterface) {
                    $this->aggregator->collect($extId, $provider);
                }
                $this->aggregator->collectManifest($manifest);
            });
            if ($ok) {
                $collectedManifests[] = $manifest;
            } else {
                $this->aggregator->remove($extId);
            }
        }

        $activeIdsList = [];
        $manifestMap = [];
        foreach ($collectedManifests as $manifest) {
            $activeIdsList[] = $manifest->getId();
            $manifestMap[$manifest->getId()] = $manifest;
        }

        if ($this->installerRegistry !== null) {
            $this->installerRegistry->installFromAggregator($this->aggregator, $activeIdsList);
        }

        $bootedManifests = [];
        foreach ($collectedManifests as $manifest) {
            $extId = $manifest->getId();
            if (isset($this->bootedProviders[$extId])) {
                $bootedManifests[] = $manifest;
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
                if (!$this->runIsolatedManifestPhase($manifest, 'boot', fn () => $provider->boot($runtimeContext))) {
                    $this->aggregator->remove($extId);
                    $this->installerRegistry?->uninstallAll($extId);
                    unset($manifestMap[$extId]);
                    $activeIdsList = array_values(array_filter($activeIdsList, static fn (string $id): bool => $id !== $extId));
                    continue;
                }
                $this->bootedProviders[$extId] = true;
            }
            $bootedManifests[] = $manifest;
        }

        $sortedManifests = $bootedManifests;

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
            if (!$this->cacheService->hasValidCache($stateSnapshot->getRevision(), $fingerprint, $this->scope->getKey(), $appRelease)) {
                $this->cacheService->saveSnapshot($this->currentSnapshot, $fingerprint, $appRelease);
            }
        } catch (\Throwable $e) {
            error_log(sprintf('Extension snapshot cache save failed: %s', $e->getMessage()));
        }

        return $this->currentSnapshot;
    }

    public function getCurrentSnapshot(): ?ExtensionRuntimeSnapshot { return $this->currentSnapshot; }
    public function getCompiledSnapshot(): ?CompiledRuntimeSnapshot { return $this->currentCompiledSnapshot; }
    public function getContributionAggregator(): ContributionAggregator { return $this->aggregator; }
    public function getDiscoveredManifests(): array { return $this->discoveredManifests; }
    public function isFailed(string $extensionId): bool { return isset($this->faultedExtensions[$extensionId]); }

    public function getStatus(string $extensionId): ExtensionState
    {
        if (isset($this->faultedExtensions[$extensionId])) {
            return ExtensionState::SAFE_MODE;
        }
        if ($this->currentSnapshot !== null && $this->currentSnapshot->isExtensionActive($extensionId)) {
            return ExtensionState::ACTIVE;
        }
        return isset($this->discoveredManifests[$extensionId]) ? ExtensionState::DISABLED : ExtensionState::INSTALLED;
    }

    public function detach(string $extensionId, ContainerInterface $container): void
    {
        $instantiated = $this->providerRegistrar->getInstantiatedProviders();
        $provider = $instantiated[$extensionId] ?? null;
        $manifest = $this->discoveredManifests[$extensionId] ?? null;
        if ($provider instanceof ExtensionProviderInterface && method_exists($provider, 'detach')) {
            $env = (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
            $debug = (bool)($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: false);
            $basePath = $manifest instanceof ExtensionManifest ? $manifest->getBasePath() : '';
            $provider->detach(new ExtensionRuntimeContext($container, $extensionId, $basePath, $env, $debug));
        }
        unset($this->bootedProviders[$extensionId]);
        $this->aggregator->remove($extensionId);
        $this->installerRegistry?->uninstallAll($extensionId);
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

    private function runIsolatedManifestPhase(ExtensionManifest $manifest, string $phase, callable $operation): bool
    {
        $isCore = $manifest->getActivationMode() === 'always' || $manifest->getType() === \Framework\Contracts\Extension\ExtensionType::MODULE;
        try {
            $operation();
            return true;
        } catch (\Framework\Contracts\Extension\StateConflictException $e) {
            throw $e;
        } catch (\Throwable $e) {
            if ($isCore) {
                throw $e;
            }
            $extId = $manifest->getId();
            $this->faultedExtensions[$extId] = ['phase' => $phase, 'message' => $e->getMessage(), 'exception' => $e::class];
            if ($this->faultObserver !== null) {
                ($this->faultObserver)($extId, $phase, $e);
            }
            return false;
        }
    }
}
