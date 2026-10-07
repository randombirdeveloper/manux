<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateConflictException;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;

final class InMemoryExtensionStateStore implements ExtensionStateRepositoryInterface, ExtensionStateStoreInterface
{
    private array $revisions = ['global' => 1];
    private array $overrides = ['global' => []];

    public function __construct(array $initialOverrides = [], int $initialRevision = 1)
    {
        $this->overrides['global'] = $initialOverrides;
        $this->revisions['global'] = $initialRevision;
    }

    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
    {
        $scopeObj = $scope instanceof ExtensionScope
            ? $scope
            : ($scope === 'global' || $scope === 'default' ? ExtensionScope::global() : ExtensionScope::tenant($scope));

        $globalOverrides = $this->overrides['global'] ?? [];
        $globalRevision = $this->revisions['global'] ?? 1;

        if ($scopeObj->isGlobal()) {
            return new ExtensionStateSnapshot(
                $scopeObj,
                $globalRevision,
                $globalOverrides,
                [],
                '',
                time()
            );
        }

        $tenantKey = $scopeObj->getKey();
        $tenantOverrides = $this->overrides[$tenantKey] ?? [];
        $tenantRevision = $this->revisions[$tenantKey] ?? 0;

        $mergedOverrides = array_merge($globalOverrides, $tenantOverrides);
        $effectiveRevision = $tenantRevision > 0 ? $tenantRevision : $globalRevision;

        return new ExtensionStateSnapshot(
            $scopeObj,
            $effectiveRevision,
            $mergedOverrides,
            [],
            '',
            time()
        );
    }

    public function commit(
        ExtensionScope|string $scope,
        int|array $expectedRevision,
        array|int $overrides
    ): bool|ExtensionStateSnapshot {
        $actualRevision = is_int($expectedRevision) ? $expectedRevision : (is_int($overrides) ? $overrides : 1);
        $actualOverrides = is_array($overrides) ? $overrides : (is_array($expectedRevision) ? $expectedRevision : []);

        $scopeObj = $scope instanceof ExtensionScope
            ? $scope
            : ($scope === 'global' || $scope === 'default' ? ExtensionScope::global() : ExtensionScope::tenant($scope));

        $scopeKey = $scopeObj->getKey();
        $currentRevision = $this->revisions[$scopeKey] ?? 1;

        if ($currentRevision !== $actualRevision) {
            throw new ExtensionStateConflictException(
                "State revision conflict: expected {$actualRevision}, found {$currentRevision}"
            );
        }

        $newRevision = $actualRevision + 1;
        $this->revisions[$scopeKey] = $newRevision;

        if (!isset($this->overrides[$scopeKey])) {
            $this->overrides[$scopeKey] = [];
        }

        if (array_is_list($actualOverrides)) {
            $this->overrides[$scopeKey] = [];
            foreach ($actualOverrides as $extId) {
                $this->overrides[$scopeKey][(string)$extId] = true;
            }
        } else {
            foreach ($actualOverrides as $extId => $enabled) {
                $this->overrides[$scopeKey][(string)$extId] = (bool)$enabled;
            }
        }

        return true;
    }

    public function getActiveExtensionIds(): array
    {
        $snapshot = $this->read(ExtensionScope::global());
        $active = [];
        foreach ($snapshot->getOverrides() as $id => $enabled) {
            if ($enabled === true) {
                $active[] = (string)$id;
            }
        }
        return $active;
    }

    public function getRevision(): int
    {
        $snapshot = $this->read(ExtensionScope::global());
        return $snapshot->getRevision();
    }

    public function activate(string $extensionId): int
    {
        $snapshot = $this->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$extensionId] = true;
        $this->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        return $this->getRevision();
    }

    public function deactivate(string $extensionId): int
    {
        $snapshot = $this->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        $overrides[$extensionId] = false;
        $this->commit(ExtensionScope::global(), $snapshot->getRevision(), $overrides);
        return $this->getRevision();
    }

    public function isExtensionActive(string $extensionId): bool
    {
        $snapshot = $this->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        return ($overrides[$extensionId] ?? false) === true;
    }
}
