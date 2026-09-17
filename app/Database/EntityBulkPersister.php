<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Security\SqlInjectionGuard;
use PDOException;

final class EntityBulkPersister
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EntityMetadataRegistry $metadataRegistry,
        private readonly UnitOfWork $unitOfWork,
        private readonly CriteriaCompiler $criteriaCompiler
    ) {
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($values);
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);

        if (empty($values)) {
            return 0;
        }

        $pkCol = $metadata->primaryKey ? $this->criteriaCompiler->resolveColumnName($metadata, $metadata->primaryKey) : null;
        $versionCol = $metadata->versionProperty ? $this->criteriaCompiler->resolveColumnName($metadata, $metadata->versionProperty) : null;

        $sets = [];
        $params = [];
        $counter = 0;

        foreach ($values as $field => $val) {
            $col = $this->criteriaCompiler->resolveColumnName($metadata, (string)$field);
            if ($pkCol !== null && ($col === $pkCol || $field === $metadata->primaryKey)) {
                throw new PersistenceException("Cannot update primary key '{$field}' in updateWhere.");
            }
            if ($versionCol !== null && ($col === $versionCol || $field === $metadata->versionProperty)) {
                throw new PersistenceException("Cannot update optimistic lock version '{$field}' in updateWhere.");
            }
            $safeCol = SqlInjectionGuard::escapeIdentifier($col);
            $pName = 'uv_' . $safeCol . '_' . $counter++;
            $sets[] = "{$safeCol} = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($params);
        $this->unitOfWork->clearIdentityMap($entityClass);
        return (int)$stmt->rowCount();
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $params = [];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softCol = $metadata->softDeleteColumn;

        if ($softCol !== null) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softCol);
            $softDeleteSql = '';
            if (!$this->criteriaCompiler->criteriaHasField($metadata, $criteria, $softCol)) {
                $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
            }
            $pSoft = 'soft_now_' . $counter++;
            $params[$pSoft] = date('Y-m-d H:i:s');
            $sql = "UPDATE {$table} SET {$safeSoftCol} = :{$pSoft} WHERE 1=1{$softDeleteSql}{$whereSql}";
        } else {
            $sql = "DELETE FROM {$table} WHERE 1=1{$whereSql}";
        }

        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($params);
        $this->unitOfWork->clearIdentityMap($entityClass);
        return (int)$stmt->rowCount();
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $column = $this->criteriaCompiler->resolveColumnName($metadata, $field);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [':inc_amount' => $amount];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "UPDATE {$table} SET {$safeCol} = {$safeCol} + :inc_amount WHERE 1=1{$softDeleteSql}{$whereSql}";
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt === false) {
                return 0;
            }
            $stmt->execute($params);
            $this->unitOfWork->clearIdentityMap($entityClass);
            return (int)$stmt->rowCount();
        } catch (PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "UPDATE {$table} SET {$safeCol} = {$safeCol} + :inc_amount WHERE 1=1{$whereSql}";
                $stmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($stmt !== false) {
                    $stmt->execute($params);
                    $this->unitOfWork->clearIdentityMap($entityClass);
                    return (int)$stmt->rowCount();
                }
            }
            throw $e;
        }
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataRegistry->get($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $column = $this->criteriaCompiler->resolveColumnName($metadata, $field);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [':dec_amount' => $amount];
        $counter = 0;
        $whereSql = $this->criteriaCompiler->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteSql = $this->criteriaCompiler->buildSoftDeleteClause($metadata, $criteria);

        $sql = "UPDATE {$table} SET {$safeCol} = {$safeCol} - :dec_amount WHERE 1=1{$softDeleteSql}{$whereSql}";
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt === false) {
                return 0;
            }
            $stmt->execute($params);
            $this->unitOfWork->clearIdentityMap($entityClass);
            return (int)$stmt->rowCount();
        } catch (PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "UPDATE {$table} SET {$safeCol} = {$safeCol} - :dec_amount WHERE 1=1{$whereSql}";
                $stmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($stmt !== false) {
                    $stmt->execute($params);
                    $this->unitOfWork->clearIdentityMap($entityClass);
                    return (int)$stmt->rowCount();
                }
            }
            throw $e;
        }
    }
}
