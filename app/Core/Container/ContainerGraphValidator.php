<?php

declare(strict_types=1);

namespace App\Core\Container;

use Exception;

final class ContainerGraphValidator
{
    private array $resolving = [];

    public function startResolving(string $id): void
    {
        if (isset($this->resolving[$id])) {
            throw new Exception("Circular dependency detected: {$id}");
        }
        $this->resolving[$id] = true;
    }

    public function finishResolving(string $id): void
    {
        unset($this->resolving[$id]);
    }

    public function isResolving(string $id): bool
    {
        return isset($this->resolving[$id]);
    }

    public function reset(): void
    {
        $this->resolving = [];
    }
}
