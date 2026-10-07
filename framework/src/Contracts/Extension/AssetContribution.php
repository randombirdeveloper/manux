<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class AssetContribution
{
    private string $owner;
    private string $handle;
    private string $type;
    private string $path;
    private string $scope;
    private array $dependencies;
    private string $loading;
    private array $attributes;
    private array $conditions;

    public function __construct(
        string $owner,
        string $handle,
        string $type,
        string $path,
        string $scope = 'route',
        array $dependencies = [],
        string $loading = 'defer',
        array $attributes = [],
        array $conditions = []
    ) {
        $this->owner = $owner;
        $this->handle = $handle;
        $this->type = strtolower($type);
        $this->path = $path;
        $this->scope = $scope;
        $this->dependencies = $dependencies;
        $this->loading = strtolower($loading);
        $this->attributes = $attributes;
        $this->conditions = $conditions;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getHandle(): string
    {
        return $this->handle;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getSrc(): string
    {
        return $this->path;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function getDependencies(): array
    {
        return $this->dependencies;
    }

    public function getLoading(): string
    {
        return $this->loading;
    }

    public function isDefer(): bool
    {
        return $this->loading === 'defer';
    }

    public function isAsync(): bool
    {
        return $this->loading === 'async';
    }

    public function isModule(): bool
    {
        return !empty($this->attributes['module']);
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getConditions(): array
    {
        return $this->conditions;
    }

    public function withOwner(string $owner): self
    {
        $clone = clone $this;
        $clone->owner = $owner;
        return $clone;
    }

    public function toArray(): array
    {
        return [
            'owner' => $this->owner,
            'handle' => $this->handle,
            'type' => $this->type,
            'path' => $this->path,
            'scope' => $this->scope,
            'dependencies' => $this->dependencies,
            'loading' => $this->loading,
            'attributes' => $this->attributes,
            'conditions' => $this->conditions,
        ];
    }
}
