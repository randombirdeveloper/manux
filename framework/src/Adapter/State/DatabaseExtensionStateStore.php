<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Adapter\Database\PdoDriverDialect;
use Framework\Contracts\Extension\ExtensionScope;
use Framework\Contracts\Extension\ExtensionStateConflictException;
use Framework\Contracts\Extension\ExtensionStateRepositoryInterface;
use Framework\Contracts\Extension\ExtensionStateSnapshot;
use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use PDO;
use Throwable;

final class DatabaseExtensionStateStore implements ExtensionStateRepositoryInterface, ExtensionStateStoreInterface
{
    private const DEFAULT_REVISION = 1;

    private PDO $pdo;
    private static array $snapshotCache = [];
    private static array $tablesEnsured = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $pdoId = spl_object_id($pdo);
        if (PdoDriverDialect::isFallbackDriver($this->pdo) && !isset(self::$tablesEnsured[$pdoId])) {
            $this->ensureTablesExist();
            self::$tablesEnsured[$pdoId] = true;
        }
    }

    public function read(ExtensionScope|string $scope): ExtensionStateSnapshot
    {
        $scopeObj = $scope instanceof ExtensionScope
            ? $scope
            : ($scope === 'global' || $scope === 'default' ? ExtensionScope::global() : ExtensionScope::tenant($scope));

        $pdoId = spl_object_id($this->pdo);
        $cacheKey = $scopeObj->isGlobal() ? 'global' : $scopeObj->getKey();
        if (isset(self::$snapshotCache[$pdoId][$cacheKey])) {
            return self::$snapshotCache[$pdoId][$cacheKey];
        }

        try {
            $globalOverrides = $this->fetchOverrides('global');
            $globalRevision = $this->fetchRevision('global');
        } catch (Throwable) {
            $this->ensureTablesExist();
            self::$tablesEnsured[$pdoId] = true;
            $globalOverrides = $this->fetchOverrides('global');
            $globalRevision = $this->fetchRevision('global');
        }

        if ($scopeObj->isGlobal()) {
            return self::$snapshotCache[$pdoId][$cacheKey] = new ExtensionStateSnapshot(
                $scopeObj,
                $globalRevision,
                $globalOverrides,
                [],
                '',
                time()
            );
        }

        $tenantKey = $scopeObj->getKey();
        $tenantOverrides = $this->fetchOverrides($tenantKey);
        $tenantRevision = $this->fetchRevision($tenantKey);

        $mergedOverrides = array_merge($globalOverrides, $tenantOverrides);
        $effectiveRevision = $tenantRevision > 0 ? $tenantRevision : $globalRevision;

        return self::$snapshotCache[$pdoId][$cacheKey] = new ExtensionStateSnapshot(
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
        $now = date('Y-m-d H:i:s');
        $pdoId = spl_object_id($this->pdo);
        if (!isset(self::$tablesEnsured[$pdoId])) {
            $this->ensureTablesExist();
            self::$tablesEnsured[$pdoId] = true;
        }

        $this->pdo->beginTransaction();
        try {
            $currentRevision = $this->fetchRevisionForUpdate($scopeKey);
            if ($currentRevision !== $actualRevision) {
                throw new ExtensionStateConflictException(
                    "State revision conflict: expected {$actualRevision}, found {$currentRevision}"
                );
            }

            $newRevision = $actualRevision + 1;
            $this->upsertRevision($scopeKey, $newRevision, $now);

            $stmtUpsert = $this->getUpsertStateStatement();
            if (array_is_list($actualOverrides)) {
                $this->pdo->prepare('DELETE FROM extension_states WHERE scope_key = ?')->execute([$scopeKey]);
                foreach ($actualOverrides as $extId) {
                    $stmtUpsert->execute([$scopeKey, (string)$extId, 1, $now]);
                }
            } else {
                foreach ($actualOverrides as $extId => $enabled) {
                    $stmtUpsert->execute([$scopeKey, (string)$extId, $enabled ? 1 : 0, $now]);
                }
            }

            $this->pdo->commit();
            unset(self::$snapshotCache[$pdoId]);

            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            unset(self::$snapshotCache[$pdoId]);
            throw $e;
        }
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

    private function fetchRevision(string $scopeKey): int
    {
        $stmt = $this->pdo->prepare('SELECT revision FROM extension_state_revisions WHERE scope_key = :scope');
        $stmt->execute([':scope' => $scopeKey]);
        $val = $stmt->fetchColumn();
        return $val !== false && $val !== null ? (int)$val : self::DEFAULT_REVISION;
    }

    private function fetchRevisionForUpdate(string $scopeKey): int
    {
        $sql = PdoDriverDialect::compileSelectRevisionForUpdateSql($this->pdo);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':scope' => $scopeKey]);
        $val = $stmt->fetchColumn();

        if ($val === false || $val === null) {
            $this->upsertRevision($scopeKey, self::DEFAULT_REVISION, date('Y-m-d H:i:s'));
            return self::DEFAULT_REVISION;
        }

        return (int)$val;
    }

    private function fetchOverrides(string $scopeKey): array
    {
        $stmt = $this->pdo->prepare('SELECT extension_id, enabled FROM extension_states WHERE scope_key = :scope');
        $stmt->execute([':scope' => $scopeKey]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $overrides = [];
        foreach ($rows as $row) {
            $overrides[(string)$row['extension_id']] = (bool)$row['enabled'];
        }

        return $overrides;
    }

    private function upsertRevision(string $scopeKey, int $revision, string $now): void
    {
        $stmt = $this->pdo->prepare(PdoDriverDialect::compileUpsertRevisionSql($this->pdo));
        $stmt->execute([$scopeKey, $revision, $now]);
    }

    private function getUpsertStateStatement(): \PDOStatement
    {
        return $this->pdo->prepare(PdoDriverDialect::compileUpsertExtensionStateSql($this->pdo));
    }

    private function ensureTablesExist(): void
    {
        foreach (PdoDriverDialect::compileCreateExtensionStateTablesSql($this->pdo) as $sql) {
            $this->pdo->exec($sql);
        }
    }
}
