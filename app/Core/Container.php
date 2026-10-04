<?php

declare(strict_types=1);

namespace App\Core;

use Exception;
use Psr\Container\ContainerInterface;
use Framework\Contracts\ScopedContainerInterface;
use Framework\Contracts\ServiceBinderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;

class Container implements ContainerInterface, ServiceBinderInterface, ScopedContainerInterface, RegistrationContext, RuntimeContext
{
    private static ?Container $instance = null;
    private ContainerAutowirer $autowirer;
    private array $bindings = [];
    private array $instances = [];
    private array $singletons = [];
    private array $scoped = [];
    private array $scopedInstances = [];
    private array $deferredProviders = [];
    private array $resolving = [];

    public function __construct()
    {
        self::$instance = $this;
        $this->autowirer = new ContainerAutowirer();
        $this->instances[self::class] = $this;
        $this->instances[ContainerInterface::class] = $this;
    }

    public static function getInstance(): Container
    {
        if (self::$instance === null) {
            self::$instance = new Container();
        }
        return self::$instance;
    }

    public static function setInstance(?Container $container): void
    {
        self::$instance = $container;
    }

    public static function clearReflectionCache(): void
    {
        ContainerAutowirer::clearReflectionCache();
    }

    public function bind(string $abstract, mixed $concrete = null): void
    {
        unset($this->instances[$abstract], $this->scopedInstances[$abstract]);
        if ($concrete === null) {
            $concrete = $abstract;
        }
        $this->bindings[$abstract] = $concrete;
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete);
        $this->singletons[$abstract] = true;
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        $this->bind($abstract, $concrete);
        $this->scoped[$abstract] = true;
    }

    public function lazy(string $abstract, \Closure $factory): void
    {
        $this->bind($abstract, static function (Container $c) use ($factory): \Closure {
            $resolved = null;
            return static function () use (&$resolved, $factory, $c): mixed {
                if ($resolved === null) {
                    $resolved = $factory($c);
                }
                return $resolved;
            };
        });
    }

    public function forgetScoped(): void
    {
        $this->scopedInstances = [];
    }

    public function getScoped(): array
    {
        return $this->scoped;
    }

    public function addDeferredProvider(string|object $provider, array $provides = []): void
    {
        if (empty($provides)) {
            if ($provider instanceof DeferredServiceProviderInterface) {
                $provides = $provider->provides();
            } elseif (is_string($provider) && is_subclass_of($provider, DeferredServiceProviderInterface::class)) {
                $instance = new $provider();
                $provides = $instance->provides();
            }
        }
        foreach ($provides as $service) {
            $this->deferredProviders[(string)$service] = $provider;
        }
    }

    private function resolveDeferred(string $id): void
    {
        if (isset($this->deferredProviders[$id])) {
            $provider = $this->deferredProviders[$id];
            unset($this->deferredProviders[$id]);
            if (is_string($provider)) {
                $instance = new $provider();
            } else {
                $instance = $provider;
            }
            if ($instance instanceof DeferredServiceProviderInterface || method_exists($instance, 'register')) {
                $instance->register($this);
            }
        }
    }

    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    public function getBindings(): array
    {
        return $this->bindings;
    }

    public function getInstances(): array
    {
        return $this->instances;
    }

    public function getSingletons(): array
    {
        return $this->singletons;
    }

    public function make(string $concrete, array $parameters = []): object
    {
        return $this->autowirer->build($concrete, $this);
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->scopedInstances[$id])) {
            return $this->scopedInstances[$id];
        }

        $this->resolveDeferred($id);

        if (!$this->has($id)) {
            throw new \Framework\Container\Exception\EntryNotFoundException("No entry found for identifier: {$id}");
        }

        if (isset($this->resolving[$id])) {
            throw new Exception("Circular dependency detected: {$id}");
        }

        $this->resolving[$id] = true;

        try {
            $concrete = $this->bindings[$id] ?? $id;

            if ($concrete instanceof \Closure) {
                $object = $concrete($this);
            } else {
                $object = $this->autowirer->build($concrete, $this);
            }

            if (isset($this->singletons[$id])) {
                $this->instances[$id] = $object;
            } elseif (isset($this->scoped[$id])) {
                $this->scopedInstances[$id] = $object;
            }

            return $object;
        } finally {
            unset($this->resolving[$id]);
        }
    }

    public function hasBindingOrInstance(string $id): bool
    {
        return isset($this->bindings[$id])
            || isset($this->instances[$id])
            || isset($this->scopedInstances[$id])
            || isset($this->deferredProviders[$id]);
    }

    public function has(string $id): bool
    {
        if ($this->hasBindingOrInstance($id)) {
            return true;
        }

        if (class_exists($id)) {
            return $this->autowirer->canBuild($id, $this);
        }

        return false;
    }

    public static function getCachePath(): string
    {
        return ContainerCacheManager::getCachePath();
    }

    public function compileCache(?string $cachePath = null): int
    {
        return ContainerCacheManager::compileCache(
            $this->bindings,
            $this->singletons,
            $this->scoped,
            $cachePath
        );
    }

    public function loadCompiledCache(?string $cachePath = null): bool
    {
        return ContainerCacheManager::loadCompiledCache(
            $this->bindings,
            $this->singletons,
            $this->scoped,
            $cachePath
        );
    }

    public static function clearCache(?string $cachePath = null): bool
    {
        return ContainerCacheManager::clearCache($cachePath);
    }

    public function extensionId(): string
    {
        return 'app';
    }

    public function getExtensionId(): string
    {
        return 'app';
    }

    public function extensionBasePath(): string
    {
        return Path::base();
    }

    public function getBasePath(): string
    {
        return Path::base();
    }

    public function getEnvironment(): string
    {
        return (string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
    }

    public function isDebug(): bool
    {
        return filter_var($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN);
    }
}
