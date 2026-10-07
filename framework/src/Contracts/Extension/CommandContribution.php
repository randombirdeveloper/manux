<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class CommandContribution
{
    private string $name;
    private string $service;
    private string $owner;

    public function __construct(string $name, string $service, string $owner = '')
    {
        $this->name = $name;
        $this->service = $service;
        $this->owner = $owner;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getService(): string
    {
        return $this->service;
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

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'service' => $this->service,
            'owner' => $this->owner,
        ];
    }
}
