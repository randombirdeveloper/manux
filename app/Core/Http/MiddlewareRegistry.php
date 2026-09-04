<?php

declare(strict_types=1);

namespace App\Core\Http;

use App\Core\Container;
use InvalidArgumentException;
use Psr\Http\Server\MiddlewareInterface;

final class MiddlewareRegistry
{
    private static ?self $defaultInstance = null;

    private array $middlewares = [];

    private bool $loaded = false;

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
            self::$defaultInstance->ensureLoaded();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $this->loadFromFeatures();
    }

    public function register(MiddlewareDefinition $definition): void
    {
        $this->ensureLoaded();
        $alias = $definition->getAlias();
        if (isset($this->middlewares[$alias])) {
            throw new InvalidArgumentException("Middleware with alias '{$alias}' is already registered.");
        }

        $this->middlewares[$alias] = $definition;
    }

    public function has(string $alias): bool
    {
        $this->ensureLoaded();
        return isset($this->middlewares[$alias]);
    }

    public function get(string $alias): ?MiddlewareDefinition
    {
        $this->ensureLoaded();
        return $this->middlewares[$alias] ?? null;
    }

    public function resolve(string $alias, ?Container $container = null): MiddlewareInterface
    {
        $this->ensureLoaded();
        $definition = $this->get($alias);
        if ($definition === null) {
            throw new InvalidArgumentException("Middleware '{$alias}' not found in registry.");
        }

        $handler = $definition->getHandler();
        if ($handler instanceof MiddlewareInterface) {
            return $handler;
        }

        if (is_string($handler) && class_exists($handler)) {
            if ($container !== null && $container->has($handler)) {
                $instance = $container->get($handler);
            } else {
                $instance = new $handler();
            }

            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        throw new InvalidArgumentException("Middleware handler for '{$alias}' does not resolve to MiddlewareInterface.");
    }

    public function all(): array
    {
        $this->ensureLoaded();
        return $this->middlewares;
    }

    public function reset(): void
    {
        $this->middlewares = [];
        $this->loaded = false;
    }

    private function loadFromFeatures(): void
    {
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        if (empty($manifests)) {
            $this->loadBootstrapManifests();
            $manifests = $registry->getManifests();
        }

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            foreach ($provider->middlewares() as $middleware) {
                if ($middleware instanceof MiddlewareDefinition) {
                    $this->register($middleware);
                }
            }
        }
    }

    private function loadBootstrapManifests(): void
    {
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        $modulesConfigFile = dirname(__DIR__, 3) . '/config/modules.php';
        if (file_exists($modulesConfigFile)) {
            $providers = require $modulesConfigFile;
            if (is_array($providers)) {
                foreach ($providers as $providerClass) {
                    if (is_string($providerClass) && class_exists($providerClass) && method_exists($providerClass, 'manifest')) {
                        $manifest = $providerClass::manifest();
                        if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                            $registry->registerManifest($manifest);
                        }
                    }
                }
            }
        }

        $pluginManifests = glob(dirname(__DIR__, 3) . '/app/Plugins/*/manifest.php') ?: [];
        foreach ($pluginManifests as $manifestFile) {
            $manifest = require $manifestFile;
            if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }
}
