<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionRuntimeSnapshot
{
    private ExtensionScope $scope;
    private int $revision;
    private array $activeIds;
    private array $manifests;
    private int $timestamp;
    private string $fingerprint;

    public function __construct(
        int $revision,
        array $activeIds,
        array $manifests,
        ?int $timestamp = null,
        ?string $fingerprint = null,
        ?ExtensionScope $scope = null
    ) {
        $this->revision = $revision;
        $this->activeIds = array_values(array_unique(array_filter($activeIds, 'is_string')));
        $this->manifests = $manifests;
        $this->timestamp = $timestamp ?? time();
        $this->scope = $scope ?? ExtensionScope::global();
        $this->fingerprint = $fingerprint ?? $this->computeFingerprint();
    }

    public function getScope(): ExtensionScope
    {
        return $this->scope;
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

    public function getManifests(): array
    {
        return $this->manifests;
    }

    public function getSortedManifests(): array
    {
        return $this->manifests;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getFingerprint(): string
    {
        return $this->fingerprint;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->activeIds, true);
    }

    public function isActive(string $extensionId): bool
    {
        return $this->isExtensionActive($extensionId);
    }

    public function getManifest(string $extensionId): ?ExtensionManifest
    {
        foreach ($this->manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest && $manifest->getId() === $extensionId) {
                return $manifest;
            }
        }
        return null;
    }

    public function toArray(): array
    {
        $manifestScalars = [];
        foreach ($this->manifests as $m) {
            if ($m instanceof ExtensionManifest) {
                $manifestScalars[$m->getId()] = $m->toArray();
            } elseif (is_array($m)) {
                $manifestScalars[$m['id'] ?? ''] = $m;
            }
        }

        return [
            'scope' => $this->scope->getKey(),
            'revision' => $this->revision,
            'activeIds' => $this->activeIds,
            'manifests' => $manifestScalars,
            'timestamp' => $this->timestamp,
            'fingerprint' => $this->fingerprint,
        ];
    }

    private function computeFingerprint(): string
    {
        $manifestSummaries = [];
        foreach ($this->manifests as $m) {
            if ($m instanceof ExtensionManifest) {
                $manifestSummaries[$m->getId()] = $m->getVersion() . ':' . $m->getContractVersion();
            } elseif (is_array($m)) {
                $manifestSummaries[$m['id'] ?? ''] = ($m['version'] ?? '1.0.0') . ':' . ($m['contractVersion'] ?? 'missing');
            }
        }
        ksort($manifestSummaries);

        return hash('xxh128', (string)json_encode([
            'scope' => $this->scope->getKey(),
            'revision' => $this->revision,
            'active' => $this->activeIds,
            'manifests' => $manifestSummaries,
        ]));
    }
}
