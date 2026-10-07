<?php

declare(strict_types=1);

namespace App\Core\Container;

use App\Core\DeferredServiceProviderInterface;

final class ContainerDefinitionRegistry
{
    private array $bindings = [];
    private array $singletons = [];
    private array $scoped = [];
    private array $deferredProviders = [];

    public function bind(string $abstract, mixed $concrete = null): void
    {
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

    public function isSingleton(string $id): bool
    {
        return isset($this->singletons[$id]);
    }

    public function isScoped(string $id): bool
    {
        return isset($this->scoped[$id]);
    }

    public function getConcrete(string $id): mixed
    {
        return $this->bindings[$id] ?? $id;
    }

    public function hasBinding(string $id): bool
    {
        return isset($this->bindings[$id]);
    }

    public function getBindings(): array
    {
        return $this->bindings;
    }

    public function getSingletons(): array
    {
        return $this->singletons;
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

    public function hasDeferred(string $id): bool
    {
        return isset($this->deferredProviders[$id]);
    }

    public function popDeferred(string $id): mixed
    {
        $provider = $this->deferredProviders[$id] ?? null;
        unset($this->deferredProviders[$id]);
        return $provider;
    }
}
