<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\ConfigInterface;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use Framework\Contracts\ServiceBinderInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class BootCoordinator
{
    private const ERROR_PROVIDER_INSTANCE = 'Could not create provider instance for class: ';

    private array $sources = [];
    private ExtensionStateStoreInterface $stateStore;
    private ManifestValidator $validator;
    private DependencyResolver $resolver;
    private ContributionAggregator $aggregator;
    private ProviderFactoryInterface $providerFactory;
    private ?ExtensionSnapshot $currentSnapshot = null;
    private array $discoveredManifests = [];
    private array $instantiatedProviders = [];

    public function __construct(
        ExtensionStateStoreInterface $stateStore,
        ?ManifestValidator $validator = null,
        ?DependencyResolver $resolver = null,
        ?ContributionAggregator $aggregator = null,
        ?ProviderFactoryInterface $providerFactory = null
    ) {
        $this->stateStore = $stateStore;
        $this->validator = $validator ?? new ManifestValidator($providerFactory);
        $this->resolver = $resolver ?? new DependencyResolver();
        $this->aggregator = $aggregator ?? new ContributionAggregator();
        $this->providerFactory = $providerFactory ?? new NativeProviderFactory();
    }

    public function addSource(ExtensionSourceInterface $source): self
    {
        $this->sources[] = $source;
        return $this;
    }

    public function setProviderFactory(ProviderFactoryInterface $providerFactory): self
    {
        $this->providerFactory = $providerFactory;
        return $this;
    }

    public function getProviderFactory(): ProviderFactoryInterface
    {
        return $this->providerFactory;
    }

    public function boot(ContainerInterface $container): ExtensionSnapshot
    {
        $this->discover();

        $activeIds = $this->stateStore->getActiveExtensionIds();
        $sortedManifests = $this->resolver->resolve($this->discoveredManifests, $activeIds);

        $this->aggregator->reset();
        $this->instantiatedProviders = [];

        foreach ($sortedManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            $configRes = $manifest->getConfigResource();
            if ($configRes !== null) {
                $configPath = rtrim($manifest->getBasePath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($configRes, '/\\');
                $extConfig = $this->loadConfigFile($configPath);
                if ($extConfig !== [] && $container->has(ConfigInterface::class)) {
                    $configService = $container->get(ConfigInterface::class);
                    if ($configService instanceof ConfigInterface) {
                        $configService->set('extensions.' . $manifest->getId(), $extConfig);
                    }
                }
            }
        }

        foreach ($sortedManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            $provider = $this->resolveProvider($manifest->getProviderClass(), $container);
            $this->instantiatedProviders[$manifest->getId()] = $provider;
            $regContext = new ExtensionRegistrationContext($container, $manifest->getId(), $manifest->getBasePath());
            $provider->register($regContext);
            $this->aggregator->collect($manifest->getId(), $provider);
        }

        foreach ($sortedManifests as $manifest) {
            if (!$manifest instanceof ExtensionManifest) {
                continue;
            }
            $provider = $this->instantiatedProviders[$manifest->getId()] ?? null;
            if ($provider instanceof ExtensionProviderInterface) {
                $runtimeContext = new ExtensionRuntimeContext(
                    $container,
                    $manifest->getId(),
                    $manifest->getBasePath(),
                    (string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production'),
                    (bool)($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: false)
                );
                $provider->boot($runtimeContext);
            }
        }

        $activeIdsList = [];
        foreach ($sortedManifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $activeIdsList[] = $manifest->getId();
            }
        }

        $this->currentSnapshot = new ExtensionSnapshot(
            $this->stateStore->getRevision(),
            $activeIdsList,
            $sortedManifests
        );

        if ($container instanceof ServiceBinderInterface) {
            $container->instance(ExtensionSnapshot::class, $this->currentSnapshot);
            $container->instance(ContributionAggregator::class, $this->aggregator);
        }

        return $this->currentSnapshot;
    }

    public function discover(): array
    {
        $this->discoveredManifests = [];
        $existingIds = [];
        $autoloader = ExtensionAutoloader::getInstance();

        foreach ($this->sources as $source) {
            if (!$source instanceof ExtensionSourceInterface) {
                continue;
            }
            foreach ($source->discover() as $manifest) {
                if (!$manifest instanceof ExtensionManifest) {
                    continue;
                }
                $autoload = $manifest->getAutoload();
                if (isset($autoload['psr-4']) && is_array($autoload['psr-4'])) {
                    foreach ($autoload['psr-4'] as $prefix => $path) {
                        $autoloader->addPsr4((string)$prefix, (string)$path, $manifest->getBasePath());
                    }
                }
                $this->validator->validate($manifest, $existingIds);
                $existingIds[] = $manifest->getId();
                $this->discoveredManifests[$manifest->getId()] = $manifest;
            }
        }

        $autoloader->persistCache();

        return $this->discoveredManifests;
    }

    public function getCurrentSnapshot(): ?ExtensionSnapshot
    {
        return $this->currentSnapshot;
    }

    public function getContributionAggregator(): ContributionAggregator
    {
        return $this->aggregator;
    }

    public function getDiscoveredManifests(): array
    {
        return $this->discoveredManifests;
    }

    private function resolveProvider(string $providerClass, ContainerInterface $container): ExtensionProviderInterface
    {
        if ($this->providerFactory->supports($providerClass)) {
            return $this->providerFactory->create($providerClass, $container);
        }

        if ($container->has($providerClass)) {
            $instance = $container->get($providerClass);
            if ($instance instanceof ExtensionProviderInterface) {
                return $instance;
            }
        }

        if (!class_exists($providerClass)) {
            throw new InvalidArgumentException(self::ERROR_PROVIDER_INSTANCE . $providerClass);
        }

        $instance = new $providerClass();
        if (!$instance instanceof ExtensionProviderInterface) {
            throw new InvalidArgumentException(self::ERROR_PROVIDER_INSTANCE . $providerClass);
        }

        return $instance;
    }

    private function loadConfigFile(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        if (str_ends_with($path, '.json')) {
            $raw = file_get_contents($path);
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                return is_array($decoded) ? $decoded : [];
            }
            return [];
        }

        $loaded = (static function (string $file): mixed {
            return require $file;
        })($path);

        return is_array($loaded) ? $loaded : [];
    }
}
