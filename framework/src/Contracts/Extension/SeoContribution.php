<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class SeoContribution
{
    private string $owner;
    private string $routePattern;
    private ?string $titlePattern;
    private ?string $descriptionPattern;
    private string $robots;
    private ?string $structuredDataProvider;
    private array $canonicalAllowlist;

    public function __construct(
        string $owner,
        string $routePattern,
        ?string $titlePattern = null,
        ?string $descriptionPattern = null,
        string $robots = 'index,follow',
        ?string $structuredDataProvider = null,
        array $canonicalAllowlist = []
    ) {
        $this->owner = $owner;
        $this->routePattern = $routePattern;
        $this->titlePattern = $titlePattern;
        $this->descriptionPattern = $descriptionPattern;
        $this->robots = $robots;
        $this->structuredDataProvider = $structuredDataProvider;
        $this->canonicalAllowlist = $canonicalAllowlist;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getRoutePattern(): string
    {
        return $this->routePattern;
    }

    public function getTitlePattern(): ?string
    {
        return $this->titlePattern;
    }

    public function getDescriptionPattern(): ?string
    {
        return $this->descriptionPattern;
    }

    public function getRobots(): string
    {
        return $this->robots;
    }

    public function getStructuredDataProvider(): ?string
    {
        return $this->structuredDataProvider;
    }

    public function getCanonicalAllowlist(): array
    {
        return $this->canonicalAllowlist;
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
            'routePattern' => $this->routePattern,
            'titlePattern' => $this->titlePattern,
            'descriptionPattern' => $this->descriptionPattern,
            'robots' => $this->robots,
            'structuredDataProvider' => $this->structuredDataProvider,
            'canonicalAllowlist' => $this->canonicalAllowlist,
        ];
    }
}
