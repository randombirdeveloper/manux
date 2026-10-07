<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class SitemapContribution
{
    private string $owner;
    private string $section;
    private string $providerClass;
    private string $changefreq;
    private float $priority;
    private int $limit;

    public function __construct(
        string $owner,
        string $section,
        string $providerClass,
        string $changefreq = 'weekly',
        float $priority = 0.5,
        int $limit = 50000
    ) {
        $this->owner = $owner;
        $this->section = $section;
        $this->providerClass = $providerClass;
        $this->changefreq = $changefreq;
        $this->priority = $priority;
        $this->limit = $limit;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getSection(): string
    {
        return $this->section;
    }

    public function getProviderClass(): string
    {
        return $this->providerClass;
    }

    public function getChangefreq(): string
    {
        return $this->changefreq;
    }

    public function getPriority(): float
    {
        return $this->priority;
    }

    public function getLimit(): int
    {
        return $this->limit;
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
            'section' => $this->section,
            'providerClass' => $this->providerClass,
            'changefreq' => $this->changefreq,
            'priority' => $this->priority,
            'limit' => $this->limit,
        ];
    }
}
