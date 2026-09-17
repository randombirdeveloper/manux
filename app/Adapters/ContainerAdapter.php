<?php

declare(strict_types=1);

namespace App\Adapters;

use Framework\Contracts\ScopedContainerInterface;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

final class ContainerAdapter implements ContainerInterface, ServiceBinderInterface, ScopedContainerInterface
{
    private ContainerInterface $inner;

    public function __construct(ContainerInterface $inner)
    {
        $this->inner = $inner;
    }

    public function get(string $id): mixed
    {
        return $this->inner->get($id);
    }

    public function has(string $id): bool
    {
        return $this->inner->has($id);
    }

    public function bind(string $abstract, mixed $concrete = null): void
    {
        if ($this->inner instanceof ServiceBinderInterface) {
            $this->inner->bind($abstract, $concrete);
        }
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        if ($this->inner instanceof ServiceBinderInterface) {
            $this->inner->singleton($abstract, $concrete);
        }
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        if ($this->inner instanceof ServiceBinderInterface) {
            $this->inner->scoped($abstract, $concrete);
        }
    }

    public function instance(string $abstract, mixed $instance): void
    {
        if ($this->inner instanceof ServiceBinderInterface) {
            $this->inner->instance($abstract, $instance);
        }
    }

    public function forgetScoped(): void
    {
        if ($this->inner instanceof ScopedContainerInterface) {
            $this->inner->forgetScoped();
        }
    }
}
