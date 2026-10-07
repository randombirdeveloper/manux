<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class MiddlewareContribution
{
    private string $alias;
    private string $service;
    private string $stage;
    private int $priority;
    private array $before;
    private array $after;
    private array $conditions;
    private string $owner;

    public function __construct(
        string $alias,
        string $service,
        string $stage = 'application',
        int $priority = 100,
        array $before = [],
        array $after = [],
        array $conditions = [],
        string $owner = ''
    ) {
        $this->alias = $alias;
        $this->service = $service;
        $this->stage = $stage;
        $this->priority = $priority;
        $this->before = $before;
        $this->after = $after;
        $this->conditions = $conditions;
        $this->owner = $owner;
    }

    public function getAlias(): string
    {
        return $this->alias;
    }

    public function getService(): string
    {
        return $this->service;
    }

    public function getServiceId(): string
    {
        return $this->service;
    }

    public function getStage(): string
    {
        return $this->stage;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getBefore(): array
    {
        return $this->before;
    }

    public function getAfter(): array
    {
        return $this->after;
    }

    public function getConditions(): array
    {
        return $this->conditions;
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
            'alias' => $this->alias,
            'service' => $this->service,
            'serviceId' => $this->service,
            'stage' => $this->stage,
            'priority' => $this->priority,
            'before' => $this->before,
            'after' => $this->after,
            'conditions' => $this->conditions,
            'owner' => $this->owner,
        ];
    }
}
