<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionStateSnapshot
{
    private ExtensionScope $scope;
    private int $revision;
    private array $overrides;
    private array $activeIds;
    private string $catalogFingerprint;
    private int $timestamp;

    public function __construct(
        ExtensionScope $scope,
        int $revision,
        array $overrides = [],
        array $activeIds = [],
        string $catalogFingerprint = '',
        ?int $timestamp = null
    ) {
        $this->scope = $scope;
        $this->revision = $revision;
        $this->overrides = $overrides;
        $this->activeIds = array_values(array_unique(array_filter($activeIds, 'is_string')));
        $this->catalogFingerprint = $catalogFingerprint;
        $this->timestamp = $timestamp ?? time();
    }

    public function getScope(): ExtensionScope
    {
        return $this->scope;
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function getOverrides(): array
    {
        return $this->overrides;
    }

    public function getActiveIds(): array
    {
        return $this->activeIds;
    }

    public function getCatalogFingerprint(): string
    {
        return $this->catalogFingerprint;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->activeIds, true);
    }

    public function hasOverride(string $extensionId): bool
    {
        return array_key_exists($extensionId, $this->overrides);
    }

    public function getOverride(string $extensionId): ?bool
    {
        return $this->overrides[$extensionId] ?? null;
    }

    public function toArray(): array
    {
        return [
            'scope' => $this->scope->getKey(),
            'revision' => $this->revision,
            'overrides' => $this->overrides,
            'activeIds' => $this->activeIds,
            'catalogFingerprint' => $this->catalogFingerprint,
            'timestamp' => $this->timestamp,
        ];
    }
}
