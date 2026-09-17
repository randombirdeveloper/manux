<?php

declare(strict_types=1);

namespace Framework\Engine;

final class ExtensionSnapshot
{
    private int $revision;
    private array $activeIds;
    private array $sortedManifests;
    private int $timestamp;

    public function __construct(int $revision, array $activeIds, array $sortedManifests, ?int $timestamp = null)
    {
        $this->revision = $revision;
        $this->activeIds = $activeIds;
        $this->sortedManifests = $sortedManifests;
        $this->timestamp = $timestamp ?? time();
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function getActiveIds(): array
    {
        return $this->activeIds;
    }

    public function getActiveExtensionIds(): array
    {
        return $this->activeIds;
    }

    public function getSortedManifests(): array
    {
        return $this->sortedManifests;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->activeIds, true);
    }
}
