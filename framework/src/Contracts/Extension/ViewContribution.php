<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ViewContribution
{
    private string $owner;
    private string $namespace;
    private string $path;

    public function __construct(string $owner, string $namespace, string $path)
    {
        $this->owner = $owner;
        $this->namespace = $namespace;
        $this->path = $path;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function withOwner(string $owner): self
    {
        $clone = clone $this;
        $clone->owner = $owner;
        return $clone;
    }

    public function getNamespace(): string
    {
        return $this->namespace;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function toArray(): array
    {
        return [
            'owner' => $this->owner,
            'namespace' => $this->namespace,
            'path' => $this->path,
        ];
    }
}
