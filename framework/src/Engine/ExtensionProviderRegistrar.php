<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\ConfigInterface;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ProviderFactoryInterface;
use InvalidArgumentException;
use Psr\Container\ContainerInterface;

final class ExtensionProviderRegistrar
{
    private const ERROR_PROVIDER_INSTANCE = 'Could not create provider instance for class: ';

    private ProviderFactoryInterface $providerFactory;
    private array $instantiatedProviders = [];
    private array $registeredProviders = [];

    public function __construct(?ProviderFactoryInterface $providerFactory = null)
    {
        $this->providerFactory = $providerFactory ?? new NativeProviderFactory();
    }

    public function setProviderFactory(ProviderFactoryInterface $providerFactory): void
    {
        $this->providerFactory = $providerFactory;
    }

    public function getProviderFactory(): ProviderFactoryInterface
    {
        return $this->providerFactory;
    }

    public function getInstantiatedProviders(): array
    {
        return $this->instantiatedProviders;
    }

    public function registerManifest(ExtensionManifest $manifest, ContainerInterface $container): void
    {
        $id = $manifest->getId();
        if (isset($this->registeredProviders[$id])) {
            return;
        }

        $configRes = $manifest->getConfigResource();
        if ($configRes !== null) {
            $configPath = rtrim($manifest->getBasePath(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($configRes, '/\\');
            $extConfig = $this->loadConfigFile($configPath);
            if ($extConfig !== [] && $container->has(ConfigInterface::class)) {
                $configService = $container->get(ConfigInterface::class);
                if ($configService instanceof ConfigInterface) {
                    $configService->set('extensions.' . $id, $extConfig);
                }
            }
        }

        $providerClass = trim($manifest->getProviderClass());
        if ($providerClass !== '') {
            $provider = $this->resolveProvider($providerClass, $container);
            $this->instantiatedProviders[$id] = $provider;

            $regContext = new ExtensionRegistrationContext($container, $id, $manifest->getBasePath(), $manifest->getCapabilities());
            $provider->register($regContext);
        }

        $this->registeredProviders[$id] = true;
    }

    public function resolveProvider(string $providerClass, ContainerInterface $container): ExtensionProviderInterface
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
