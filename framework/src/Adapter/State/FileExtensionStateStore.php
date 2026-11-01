<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateConflictException;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;

final class FileExtensionStateStore implements ExtensionStateRepositoryInterface, ExtensionStateStoreInterface
{
    private ?string $filePath;
    private bool $loaded = false;
    private ?int $lastMtime = null;
    private array $data = [
        'revisions' => ['global' => 1],
        'overrides' => ['global' => []],
    ];

    public function __construct(?string $filePath = null, array $defaultActive = [])
    {
        $this->filePath = $filePath;
        if (!empty($defaultActive)) {
            $overrides = [];
            foreach ($defaultActive as $id) {
                $overrides[(string)$id] = true;
            }
            $this->data['overrides']['global'] = $overrides;
        }

        $this->load();
    }

    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
    {
        $scopeObj = $scope instanceof ExtensionScope
            ? $scope
            : ($scope === 'global' || $scope === 'default' ? ExtensionScope::global() : ExtensionScope::tenant($scope));

        $this->load();
        $globalOverrides = $this->data['overrides']['global'] ?? [];
        $globalRevision = (int)($this->data['revisions']['global'] ?? 1);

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
        $tenantOverrides = $this->data['overrides'][$tenantKey] ?? [];
        $tenantRevision = (int)($this->data['revisions'][$tenantKey] ?? 0);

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

        $this->load(true);
        $scopeKey = $scopeObj->getKey();
        $currentRevision = (int)($this->data['revisions'][$scopeKey] ?? 1);

        if ($currentRevision !== $actualRevision) {
            throw new ExtensionStateConflictException(
                "State revision conflict: expected {$actualRevision}, found {$currentRevision}"
            );
        }

        $newRevision = $actualRevision + 1;
        $this->data['revisions'][$scopeKey] = $newRevision;

        if (!isset($this->data['overrides'][$scopeKey])) {
            $this->data['overrides'][$scopeKey] = [];
        }

        if (array_is_list($actualOverrides)) {
            $this->data['overrides'][$scopeKey] = [];
            foreach ($actualOverrides as $extId) {
                $this->data['overrides'][$scopeKey][(string)$extId] = true;
            }
        } else {
            foreach ($actualOverrides as $extId => $enabled) {
                $this->data['overrides'][$scopeKey][(string)$extId] = (bool)$enabled;
            }
        }

        $this->save();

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

    private function load(bool $force = false): void
    {
        if ($this->filePath === null || !file_exists($this->filePath)) {
            $this->loaded = true;
            return;
        }

        $mtime = @filemtime($this->filePath) ?: null;
        if (!$force && $this->loaded && $mtime !== null && $mtime === $this->lastMtime) {
            return;
        }

        $raw = file_get_contents($this->filePath);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                if (isset($decoded['revisions']) && is_array($decoded['revisions'])) {
                    $this->data['revisions'] = $decoded['revisions'];
                }
                if (isset($decoded['overrides']) && is_array($decoded['overrides'])) {
                    $this->data['overrides'] = $decoded['overrides'];
                }
            }
        }
        $this->loaded = true;
        $this->lastMtime = $mtime;
    }

    private function save(): void
    {
        if ($this->filePath === null) {
            return;
        }

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT), LOCK_EX);
        clearstatcache(true, $this->filePath);
        $this->lastMtime = @filemtime($this->filePath) ?: null;
        $this->loaded = true;
    }
}
