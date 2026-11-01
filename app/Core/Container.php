<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Container\ContainerDefinitionRegistry;
use App\Core\Container\ContainerGraphValidator;
use App\Core\Container\ContainerLifetimeStore;
use App\Core\Container\ContainerResolver;
use Closure;
use Framework\Container\Exception\EntryNotFoundException;
use Framework\Contracts\Extension\ContributionEnvelope;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RuntimeContext;
use Framework\Contracts\ScopedContainerInterface;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

class Container implements ContainerInterface, ServiceBinderInterface, ScopedContainerInterface, RegistrationContext, RuntimeContext
{
    private static ?Container $instance = null;
    private ContainerDefinitionRegistry $registry;
    private ContainerLifetimeStore $lifetimeStore;
    private ContainerGraphValidator $validator;
    private ContainerResolver $resolver;

    public function __construct()
    {
        self::$instance = $this;
        $this->registry = new ContainerDefinitionRegistry();
        $this->lifetimeStore = new ContainerLifetimeStore();
        $this->validator = new ContainerGraphValidator();
        $this->resolver = new ContainerResolver();

        $this->lifetimeStore->set(self::class, $this);
        $this->lifetimeStore->set(ContainerInterface::class, $this);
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
        $this->lifetimeStore->forget($abstract);
        $this->registry->bind($abstract, $concrete);
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        $this->lifetimeStore->forget($abstract);
        $this->registry->singleton($abstract, $concrete);
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        $this->lifetimeStore->forget($abstract);
        $this->registry->scoped($abstract, $concrete);
    }

    public function lazy(string $abstract, Closure $factory): void
    {
        $this->bind($abstract, static function (Container $c) use ($factory): Closure {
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
        $this->lifetimeStore->forgetScoped();
    }

    public function getScoped(): array
    {
        return $this->registry->getScoped();
    }

    public function addDeferredProvider(string|object $provider, array $provides = []): void
    {
        $this->registry->addDeferredProvider($provider, $provides);
    }

    public function instance(string $abstract, mixed $instance): void
    {
        $this->lifetimeStore->set($abstract, $instance);
    }

    public function getBindings(): array
    {
        return $this->registry->getBindings();
    }

    public function getInstances(): array
    {
        return $this->lifetimeStore->getInstances();
    }

    public function getSingletons(): array
    {
        return $this->registry->getSingletons();
    }

    public function make(string $concrete, array $parameters = []): object
    {
        return $this->resolver->build($concrete, $this);
    }

    public function get(string $id): mixed
    {
        if ($this->lifetimeStore->has($id)) {
            return $this->lifetimeStore->get($id);
        }
        if ($this->lifetimeStore->hasScoped($id)) {
            return $this->lifetimeStore->getScoped($id);
        }
        $this->resolveDeferred($id);
        if (!$this->has($id)) {
            throw new EntryNotFoundException("No entry found for identifier: {$id}");
        }
        $this->validator->startResolving($id);
        try {
            $concrete = $this->registry->getConcrete($id);
            $object = $this->resolver->resolve($concrete, $this);
            if ($this->registry->isSingleton($id)) {
                $this->lifetimeStore->set($id, $object);
            } elseif ($this->registry->isScoped($id)) {
                $this->lifetimeStore->setScoped($id, $object);
            }
            return $object;
        } finally {
            $this->validator->finishResolving($id);
        }
    }

    public function hasBindingOrInstance(string $id): bool
    {
        return $this->registry->hasBinding($id)
            || $this->lifetimeStore->has($id)
            || $this->lifetimeStore->hasScoped($id)
            || $this->registry->hasDeferred($id);
    }

    public function has(string $id): bool
    {
        if ($this->hasBindingOrInstance($id)) {
            return true;
        }
        return !ctype_lower($id) && class_exists($id) && $this->resolver->canBuild($id, $this);
    }

    public static function getCachePath(): string
    {
        return ContainerCacheManager::getCachePath();
    }

    public function compileCache(?string $cachePath = null): int
    {
        return ContainerCacheManager::compileCache(
            $this->registry->getBindings(),
            $this->registry->getSingletons(),
            $this->registry->getScoped(),
            $cachePath
        );
    }

    public function loadCompiledCache(?string $cachePath = null): bool
    {
        $bindings = $this->registry->getBindings();
        $singletons = $this->registry->getSingletons();
        $scoped = $this->registry->getScoped();

        $loaded = ContainerCacheManager::loadCompiledCache(
            $bindings,
            $singletons,
            $scoped,
            $cachePath
        );

        if ($loaded) {
            foreach ($bindings as $k => $v) {
                $this->registry->bind($k, $v);
            }
            foreach ($singletons as $k => $v) {
                $concrete = ($v === true) ? ($bindings[$k] ?? null) : $v;
                $this->registry->singleton($k, $concrete);
            }
            foreach ($scoped as $k => $v) {
                $concrete = ($v === true) ? ($bindings[$k] ?? null) : $v;
                $this->registry->scoped($k, $concrete);
            }
        }

        return $loaded;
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

    public function resourcePath(string $relativePath): string
    {
        return Path::base($relativePath);
    }

    public function requireCapability(string $capability): void
    {
    }

    private array $tags = [];

    public function addContribution(ContributionEnvelope $contribution): void
    {
    }

    public function contribute(mixed $contribution): void
    {
    }

    public function tag(string $serviceId, string $tag, array $attributes = []): void
    {
        $this->tags[$tag][] = ['service' => $serviceId, 'attributes' => $attributes];
    }

    public function getTagged(string $tag): array
    {
        return $this->tags[$tag] ?? [];
    }

    public function getEnvironment(): string
    {
        return (string) ($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production');
    }

    public function isDebug(): bool
    {
        return filter_var($_ENV['APP_DEBUG'] ?? getenv('APP_DEBUG') ?: false, FILTER_VALIDATE_BOOLEAN);
    }

    private function resolveDeferred(string $id): void
    {
        if ($this->registry->hasDeferred($id)) {
            $provider = $this->registry->popDeferred($id);
            $instance = is_string($provider) ? new $provider() : $provider;
            if ($instance instanceof DeferredServiceProviderInterface || method_exists($instance, 'register')) {
                $instance->register($this);
            }
        }
    }
}
