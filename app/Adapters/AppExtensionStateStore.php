<?php

declare(strict_types=1);

namespace App\Adapters;

use Framework\Adapter\State\DatabaseExtensionStateStore;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use PDO;

final class AppExtensionStateStore implements ExtensionStateRepositoryInterface, ExtensionStateStoreInterface
{
    private ExtensionStateRepositoryInterface $inner;

    public function __construct(
        ?PDO $pdo = null,
        ?string $filePath = null,
        array $defaultActive = []
    ) {
        if ($pdo !== null) {
            $this->inner = new DatabaseExtensionStateStore($pdo);
            foreach ($defaultActive as $id) {
                if (method_exists($this->inner, 'activate')) {
                    $this->inner->activate((string)$id);
                }
            }
        } else {
            $this->inner = new FileExtensionStateStore($filePath, $defaultActive);
        }
    }

    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
    {
        return $this->inner->read($scope);
    }

    public function commit(
        ExtensionScope|string $scope,
        int|array $expectedRevision,
        array|int $overrides
    ): bool|ExtensionStateSnapshot {
        return $this->inner->commit($scope, $expectedRevision, $overrides);
    }

    public function getActiveExtensionIds(): array
    {
        if (method_exists($this->inner, 'getActiveExtensionIds')) {
            return $this->inner->getActiveExtensionIds();
        }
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
        if (method_exists($this->inner, 'getRevision')) {
            return $this->inner->getRevision();
        }
        $snapshot = $this->read(ExtensionScope::global());
        return $snapshot->getRevision();
    }

    public function activate(string $extensionId): int
    {
        if (method_exists($this->inner, 'activate')) {
            return $this->inner->activate($extensionId);
        }
        return 1;
    }

    public function deactivate(string $extensionId): int
    {
        if (method_exists($this->inner, 'deactivate')) {
            return $this->inner->deactivate($extensionId);
        }
        return 1;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        if (method_exists($this->inner, 'isExtensionActive')) {
            return $this->inner->isExtensionActive($extensionId);
        }
        $snapshot = $this->read(ExtensionScope::global());
        $overrides = $snapshot->getOverrides();
        return ($overrides[$extensionId] ?? false) === true;
    }
}
