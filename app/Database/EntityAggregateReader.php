<?php

declare(strict_types=1);

namespace App\Database;

use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Security\SqlInjectionGuard;
use PDO;
use PDOException;

class EntityAggregateReader
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EntityMetadataRegistry $metadataRegistry,
        private readonly CriteriaCompiler $criteriaCompiler
    ) {
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "SELECT COUNT(*) FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            try {
                $stmt->execute($params);
                return (int)$stmt->fetchColumn();
            } catch (PDOException $e) {
                if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                    $fallbackStmt = $this->connection->getPdo()->prepare("SELECT COUNT(*) FROM {$table} WHERE 1=1{$whereSql}");
                    if ($fallbackStmt !== false) {
                        $fallbackStmt->execute($params);
                        return (int)$fallbackStmt->fetchColumn();
                    }
                }
                throw $e;
            }
        }

        return 0;
    }

    public function countDistinct(string $entityClass, string $column, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $colName = $this->criteriaCompiler->resolveColumnName($metadata, $column);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($colName);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "SELECT COUNT(DISTINCT {$safeCol}) FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        }

        return 0;
    }

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return $this->count($entityClass, $criteria) > 0;
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $column = $this->criteriaCompiler->resolveColumnName($metadata, $field);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "SELECT COALESCE(SUM({$safeCol}), 0) AS aggregate_sum FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($params);
            $val = $stmt->fetchColumn();
            if ($val === null || $val === false) {
                return 0;
            }
            return str_contains((string)$val, '.') ? (float)$val : (int)$val;
        }

        return 0;
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $column = $this->criteriaCompiler->resolveColumnName($metadata, $groupByField);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "SELECT {$safeCol} AS grp_key, COUNT(*) AS grp_count FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql} GROUP BY {$safeCol}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return [];
        }

        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $result = [];
        foreach ($rows as $row) {
            $key = $row['grp_key'] ?? '';
            $result[$key] = (int)($row['grp_count'] ?? 0);
        }

        return $result;
    }

    public function findLatestGroupedWithUser(
        string $entityClass,
        string $groupField,
        array $parentIds,
        string $userField = 'user_id'
    ): array {
        if (empty($parentIds)) {
            return [];
        }

        SqlInjectionGuard::inspect($parentIds);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $groupCol = SqlInjectionGuard::escapeIdentifier($this->criteriaCompiler->resolveColumnName($metadata, $groupField));
        $userCol = SqlInjectionGuard::escapeIdentifier($this->criteriaCompiler->resolveColumnName($metadata, $userField));
        $pkCol = SqlInjectionGuard::escapeIdentifier($metadata->primaryKey ?? 'id');
        $softDeleteCol = $metadata->softDeleteColumn;

        $userTable = 'users';
        $userPk = 'id';
        foreach ($this->metadataRegistry->all() as $meta) {
            if ($meta->table === 'users') {
                $userTable = $meta->table;
                $userPk = $meta->primaryKey ?? 'id';
                break;
            }
        }
        $safeUserTable = SqlInjectionGuard::escapeIdentifier($userTable);
        $safeUserPk = SqlInjectionGuard::escapeIdentifier($userPk);

        $softDeleteSql = '';
        $subSoftSql = '';
        if ($softDeleteCol !== null) {
            $safeSoft = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND (p.{$safeSoft} IS NULL OR p.{$safeSoft} = '' OR p.{$safeSoft} = '0')";
            $subSoftSql = " AND ({$safeSoft} IS NULL OR {$safeSoft} = '' OR {$safeSoft} = '0')";
        }

        $params = [];
        $placeholders = [];
        $counter = 0;
        foreach (array_values($parentIds) as $pid) {
            $pName = 'lp_' . $counter++;
            $placeholders[] = ":{$pName}";
            $params[$pName] = (int)$pid;
        }
        $inClause = implode(', ', $placeholders);

        $sql = "SELECT p.{$groupCol}, p.{$userCol}, p.created_at, u.username
                FROM {$table} p
                LEFT JOIN {$safeUserTable} u ON u.{$safeUserPk} = p.{$userCol}
                INNER JOIN (
                    SELECT {$groupCol}, MAX({$pkCol}) AS max_pk
                    FROM {$table}
                    WHERE {$groupCol} IN ({$inClause}){$subSoftSql}
                    GROUP BY {$groupCol}
                ) latest ON p.{$pkCol} = latest.max_pk
                WHERE 1=1{$softDeleteSql}";

        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return [];
        }

        $stmt->execute($params);
        $rows = (array)$stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $row) {
            $gid = $row[$groupCol] ?? null;
            if ($gid !== null) {
                $result[(int)$gid] = [
                    'user_id' => (int)($row[$userCol] ?? 0),
                    'username' => (string)($row['username'] ?? ''),
                    'created_at' => (string)($row['created_at'] ?? ''),
                ];
            }
        }

        return $result;
    }
}
