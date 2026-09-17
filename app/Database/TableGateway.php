<?php

declare(strict_types=1);

namespace App\Database;

use App\Database\Query\QueryBuilder;
use App\Security\SqlInjectionGuard;
use PDO;

class TableGateway
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function query(string $table, ?string $alias = null): QueryBuilder
    {
        return (new QueryBuilder($this->connection))->table($table, $alias);
    }

    public function batchInsert(string $table, array $rows): int
    {
        return $this->query($table)->batchInsert($rows);
    }

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
    {
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $safeFk = SqlInjectionGuard::escapeIdentifier($foreignKey);
        $safeRk = SqlInjectionGuard::escapeIdentifier($relatedKey);

        $pdo = $this->connection->getPdo();
        $delStmt = $pdo->prepare("DELETE FROM {$safeTable} WHERE {$safeFk} = :fid");
        if ($delStmt !== false) {
            $delStmt->execute([':fid' => $foreignId]);
        }

        if (empty($relatedIds)) {
            return;
        }

        $driver = $pdo instanceof PDO ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        $insertVerb = $driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';

        $insStmt = $pdo->prepare("{$insertVerb} INTO {$safeTable} ({$safeFk}, {$safeRk}) VALUES (:fid, :rid)");
        if ($insStmt !== false) {
            foreach ($relatedIds as $rid) {
                $insStmt->execute([':fid' => $foreignId, ':rid' => $rid]);
            }
        }
    }

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
    {
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $safeFk = SqlInjectionGuard::escapeIdentifier($foreignKey);
        $safeVal = SqlInjectionGuard::escapeIdentifier($valueColumn);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT {$safeVal} FROM {$safeTable} WHERE {$safeFk} = :fid");
        if ($stmt === false) {
            return [];
        }

        $stmt->execute([':fid' => $foreignId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
    {
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $safeFk = SqlInjectionGuard::escapeIdentifier($foreignKey);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM {$safeTable} WHERE {$safeFk} = :fid");
        if ($stmt === false) {
            return 0;
        }

        $stmt->execute([':fid' => $foreignId]);
        return (int)$stmt->rowCount();
    }

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void
    {
        if (empty($data)) {
            return;
        }

        $this->query($table)->upsert($data, $uniqueKeys);
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        return (new TableCriteriaOperations($this->connection))->findOne($table, $criteria);
    }

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return (new TableCriteriaOperations($this->connection))->find($table, $criteria, $orderBy, $limit, $offset);
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        return (new TableCriteriaOperations($this->connection))->delete($table, $criteria);
    }

    public function optimizeDatabase(): void
    {
        $pdo = $this->connection->getPdo();
        $driver = $pdo instanceof PDO ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';
        if ($driver === 'sqlite') {
            $pdo->exec('VACUUM');
            $pdo->exec('ANALYZE');
        }
    }

    public function hasTable(string $table): bool
    {
        $cleanTable = trim($table, "`'\"[] ");
        $pdo = $this->connection->getPdo();
        if ($pdo instanceof MemoryPdo) {
            return $pdo->hasTable($cleanTable);
        }
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name = :name");
        } else {
            $stmt = $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name LIMIT 1');
        }
        if ($stmt === false) {
            return false;
        }
        $stmt->execute([':name' => $cleanTable]);
        return (bool)$stmt->fetchColumn();
    }
}
