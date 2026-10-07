<?php

declare(strict_types=1);

namespace App\Core\Container;

final class ContainerLifetimeStore
{
    private array $instances = [];
    private array $scopedInstances = [];

    public function set(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
    }

    public function get(string $id): mixed
    {
        return $this->instances[$id] ?? null;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]);
    }

    public function setScoped(string $id, mixed $instance): void
    {
        $this->scopedInstances[$id] = $instance;
    }

    public function getScoped(string $id): mixed
    {
        return $this->scopedInstances[$id] ?? null;
    }

    public function hasScoped(string $id): bool
    {
        return isset($this->scopedInstances[$id]);
    }

    public function forget(string $id): void
    {
        unset($this->instances[$id], $this->scopedInstances[$id]);
    }

    public function forgetScoped(): void
    {
        $this->scopedInstances = [];
    }

    public function getInstances(): array
    {
        return $this->instances;
    }
}
