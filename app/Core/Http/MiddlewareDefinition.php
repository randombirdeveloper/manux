<?php

declare(strict_types=1);

namespace App\Core\Http;

final class MiddlewareDefinition
{
    private string $alias;
    private mixed $handler;
    private string $scope;
    private int $priority;

    public function __construct(
        string $alias,
        mixed $handler,
        string $scope = 'web',
        int $priority = 100
    ) {
        $this->alias = $alias;
        $this->handler = $handler;
        $this->scope = $scope;
        $this->priority = $priority;
    }

    public function getAlias(): string
    {
        return $this->alias;
    }

    public function getHandler(): mixed
    {
        return $this->handler;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }
}
