<?php

declare(strict_types=1);

namespace App\Database;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\TransactionPortInterface;
use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadata;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Security\SqlInjectionGuard;
use PDO;
use ReflectionClass;
use ReflectionProperty;

class EntityManager implements EntityStoreInterface, TransactionPortInterface
{
    private static array $reflectionCache = [];
    private Connection $connection;
    private EntityMetadataRegistry $metadataRegistry;
    private array $pendingInserts = [];
    private array $pendingUpdates = [];
    private array $pendingDeletes = [];
    private array $identityMap = [];

    public function __construct(?Connection $connection = null, ?EntityMetadataRegistry $metadataRegistry = null)
    {
        $this->connection = $connection ?? new Connection();
        $this->metadataRegistry = $metadataRegistry ?? new EntityMetadataRegistry();
    }

    public function clearIdentityMap(): void
    {
        $this->identityMap = [];
    }

    public function clear(): void
    {
        $this->pendingInserts = [];
        $this->pendingUpdates = [];
        $this->pendingDeletes = [];
        $this->identityMap = [];
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function persist(object $entity): void
    {
        $ref = $this->getReflection($entity);
        $primaryKey = $this->getPrimaryKeyProperty($ref, $this->metadataFor($entity::class));
        $id = $primaryKey ? $primaryKey->getValue($entity) : null;

        if ($id === null || $id === 0 || $id === '') {
            $this->pendingInserts[] = $entity;
        } else {
            $existing = $this->find($entity::class, $id);
            if ($existing === null) {
                $this->pendingInserts[] = $entity;
            } else {
                $this->pendingUpdates[] = $entity;
            }
        }
    }

    public function remove(object $entity): void
    {
        $this->pendingDeletes[] = $entity;
    }

    public function save(object $entity): void
    {
        $this->persist($entity);
        $this->flush();
    }

    public function delete(object $entity): void
    {
        $this->remove($entity);
        $this->flush();
    }

    public function flush(): void
    {
        $pdo = $this->connection->getPdo();
        $inTransactionAlready = $this->connection->inTransaction();

        if (!$inTransactionAlready) {
            $this->connection->beginTransaction();
        }

        try {
            foreach ($this->pendingInserts as $entity) {
                $this->executeInsert($pdo, $entity);
            }

            foreach ($this->pendingUpdates as $entity) {
                $this->executeUpdate($pdo, $entity);
            }

            foreach ($this->pendingDeletes as $entity) {
                $this->executeDelete($pdo, $entity);
            }

            if (!$inTransactionAlready) {
                $this->connection->commit();
            }

            $this->pendingInserts = [];
            $this->pendingUpdates = [];
            $this->pendingDeletes = [];
        } catch (\Throwable $e) {
            if (!$inTransactionAlready && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $e;
        }
    }

    public function find(string $entityClass, mixed $id): ?object
    {
        if ($id !== null && isset($this->identityMap[$entityClass][$id])) {
            return $this->identityMap[$entityClass][$id];
        }

        $metadata = $this->metadataFor($entityClass);
        $pk = $metadata->primaryKey ?? 'id';
        return $this->findOneBy($entityClass, [$pk => $id]);
    }

    public function findOneBy(string $entityClass, array $criteria = []): ?object
    {
        $results = $this->findBy($entityClass, $criteria, [], 1);
        return $results[0] ?? null;
    }

    public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array
    {
        return $this->findBy($entityClass, $criteria, $orderBy);
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $softDeleteCol = $metadata->softDeleteColumn;

        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "SELECT COUNT(*) FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            try {
                $stmt->execute($params);
                return (int)$stmt->fetchColumn();
            } catch (\PDOException $e) {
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

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return $this->count($entityClass, $criteria) > 0;
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $column = $this->resolveColumnName($metadata, $field);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);
        $softDeleteCol = $metadata->softDeleteColumn;

        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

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
        $metadata = $this->metadataFor($entityClass);
        $column = $this->resolveColumnName($metadata, $groupByField);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);
        $softDeleteCol = $metadata->softDeleteColumn;

        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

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
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $groupCol = SqlInjectionGuard::escapeIdentifier($this->resolveColumnName($metadata, $groupField));
        $userCol = SqlInjectionGuard::escapeIdentifier($this->resolveColumnName($metadata, $userField));
        $pkCol = SqlInjectionGuard::escapeIdentifier($metadata->primaryKey ?? 'id');
        $softDeleteCol = $metadata->softDeleteColumn;

        $userMetadata = $this->metadataFor(\App\Domain\Entities\User::class);
        $userTable = SqlInjectionGuard::escapeIdentifier($userMetadata->table);
        $userPk = SqlInjectionGuard::escapeIdentifier($userMetadata->primaryKey ?? 'id');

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
                LEFT JOIN {$userTable} u ON u.{$userPk} = p.{$userCol}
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

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        SqlInjectionGuard::inspect($criteria);
        SqlInjectionGuard::inspect($orderBy);
        $metadata = $this->metadataFor($entityClass);
        $colName = $this->resolveColumnName($metadata, $column);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $safeCol = SqlInjectionGuard::escapeIdentifier($colName);
        $softDeleteCol = $metadata->softDeleteColumn;

        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "SELECT {$safeCol} FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";

        if (!empty($orderBy)) {
            $orderParts = [];
            foreach ($orderBy as $field => $direction) {
                $orderCol = $this->resolveColumnName($metadata, (string)$field);
                $safeField = SqlInjectionGuard::escapeIdentifier($orderCol);
                $dir = strtoupper(trim((string)$direction));
                if ($dir !== 'ASC' && $dir !== 'DESC') {
                    throw new PersistenceException("Order direction must be ASC or DESC, got '{$direction}'.");
                }
                $orderParts[] = "{$safeField} {$dir}";
            }
            $sql .= " ORDER BY " . implode(', ', $orderParts);
        }

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT {$limit}";
        }

        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return [];
        }

        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $column = $this->resolveColumnName($metadata, $field);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [':inc_amount' => $amount];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteCol = $metadata->softDeleteColumn;
        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "UPDATE {$table} SET {$safeCol} = {$safeCol} + :inc_amount WHERE 1=1{$softDeleteSql}{$whereSql}";
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt === false) {
                return 0;
            }
            $stmt->execute($params);
            $this->identityMap[$entityClass] = [];
            return (int)$stmt->rowCount();
        } catch (\PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "UPDATE {$table} SET {$safeCol} = {$safeCol} + :inc_amount WHERE 1=1{$whereSql}";
                $stmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($stmt !== false) {
                    $stmt->execute($params);
                    $this->identityMap[$entityClass] = [];
                    return (int)$stmt->rowCount();
                }
            }
            throw $e;
        }
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $column = $this->resolveColumnName($metadata, $field);
        $safeCol = SqlInjectionGuard::escapeIdentifier($column);

        $params = [':dec_amount' => $amount];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteCol = $metadata->softDeleteColumn;
        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "UPDATE {$table} SET {$safeCol} = {$safeCol} - :dec_amount WHERE 1=1{$softDeleteSql}{$whereSql}";
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt === false) {
                return 0;
            }
            $stmt->execute($params);
            $this->identityMap[$entityClass] = [];
            return (int)$stmt->rowCount();
        } catch (\PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "UPDATE {$table} SET {$safeCol} = {$safeCol} - :dec_amount WHERE 1=1{$whereSql}";
                $stmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($stmt !== false) {
                    $stmt->execute($params);
                    $this->identityMap[$entityClass] = [];
                    return (int)$stmt->rowCount();
                }
            }
            throw $e;
        }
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

        SqlInjectionGuard::inspect($data);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();
        $driver = $pdo instanceof PDO ? (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME) : 'sqlite';

        $cols = [];
        $params = [];
        $placeholders = [];
        $counter = 0;

        foreach ($data as $col => $val) {
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            $pName = 'up_' . $safeCol . '_' . $counter++;
            $cols[] = $safeCol;
            $placeholders[] = ":{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $updateSets = [];
        foreach ($data as $col => $val) {
            if (in_array($col, $uniqueKeys, true)) {
                continue;
            }
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            if ($driver === 'sqlite') {
                $updateSets[] = "{$safeCol} = excluded.{$safeCol}";
            } else {
                $updateSets[] = "{$safeCol} = VALUES({$safeCol})";
            }
        }

        $colsList = implode(', ', $cols);
        $placesList = implode(', ', $placeholders);

        if ($driver === 'sqlite') {
            $safeConflicts = implode(', ', array_map(fn($k) => SqlInjectionGuard::escapeIdentifier((string)$k), $uniqueKeys));
            $updatesList = !empty($updateSets) ? 'DO UPDATE SET ' . implode(', ', $updateSets) : 'DO NOTHING';
            $sql = "INSERT INTO {$safeTable} ({$colsList}) VALUES ({$placesList}) ON CONFLICT({$safeConflicts}) {$updatesList}";
        } else {
            $updatesList = !empty($updateSets) ? 'ON DUPLICATE KEY UPDATE ' . implode(', ', $updateSets) : '';
            $sql = "INSERT INTO {$safeTable} ({$colsList}) VALUES ({$placesList}) {$updatesList}";
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($params);
        }
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        SqlInjectionGuard::inspect($criteria);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();

        $params = [];
        $whereParts = [];
        $counter = 0;

        foreach ($criteria as $col => $val) {
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            $pName = 'tc_' . $safeCol . '_' . $counter++;
            $whereParts[] = "{$safeCol} = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = !empty($whereParts) ? ' WHERE ' . implode(' AND ', $whereParts) : '';
        $sql = "SELECT * FROM {$safeTable}{$whereSql} LIMIT 1";

        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return null;
        }

        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $row = $rows[0] ?? null;
        return is_array($row) ? $row : null;
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $safeTable = SqlInjectionGuard::escapeIdentifier($table);
        $pdo = $this->connection->getPdo();

        $params = [];
        $whereParts = [];
        $counter = 0;

        foreach ($criteria as $col => $val) {
            $safeCol = SqlInjectionGuard::escapeIdentifier((string)$col);
            $pName = 'td_' . $safeCol . '_' . $counter++;
            $whereParts[] = "{$safeCol} = :{$pName}";
            $params[$pName] = is_bool($val) ? ($val ? 1 : 0) : $val;
        }

        $whereSql = !empty($whereParts) ? ' WHERE ' . implode(' AND ', $whereParts) : '';
        $sql = "DELETE FROM {$safeTable}{$whereSql}";

        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return 0;
        }

        $stmt->execute($params);
        return (int)$stmt->rowCount();
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($values);
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);

        if (empty($values)) {
            return 0;
        }

        $pkCol = $metadata->primaryKey ? $this->resolveColumnName($metadata, $metadata->primaryKey) : null;
        $versionCol = $metadata->versionProperty ? $this->resolveColumnName($metadata, $metadata->versionProperty) : null;

        $sets = [];
        $params = [];
        $counter = 0;

        foreach ($values as $field => $val) {
            $col = $this->resolveColumnName($metadata, (string)$field);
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

        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softDeleteCol = $metadata->softDeleteColumn;
        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE 1=1{$softDeleteSql}{$whereSql}";
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt === false) {
            return 0;
        }
        $stmt->execute($params);
        $this->identityMap[$entityClass] = [];
        return (int)$stmt->rowCount();
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        SqlInjectionGuard::inspect($criteria);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);
        $softCol = $metadata->softDeleteColumn;

        if ($softCol !== null) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softCol);
            $softDeleteSql = '';
            if (!$this->criteriaHasField($metadata, $criteria, $softCol)) {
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
        $this->identityMap[$entityClass] = [];
        return (int)$stmt->rowCount();
    }

    public function transactional(callable $operation): mixed
    {
        $alreadyInTransaction = $this->connection->inTransaction();
        if (!$alreadyInTransaction) {
            $this->connection->beginTransaction();
        }

        try {
            $result = $operation($this);
            $this->flush();
            if (!$alreadyInTransaction) {
                $this->connection->commit();
            }
            return $result;
        } catch (\Throwable $exception) {
            if (!$alreadyInTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            $this->clear();
            throw $exception;
        }
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
        $offset = 0;
        while (true) {
            $results = $this->findBy($entityClass, $criteria, ['id' => 'ASC'], $chunkSize, $offset);
            if (empty($results)) {
                break;
            }
            $callback($results);
            if (count($results) < $chunkSize) {
                break;
            }
            $offset += $chunkSize;
        }
    }

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        SqlInjectionGuard::inspect($criteria);
        SqlInjectionGuard::inspect($orderBy);

        if ($limit !== null && $limit < 0) {
            throw new PersistenceException("Limit cannot be negative: {$limit}.");
        }
        if ($offset !== null && $offset < 0) {
            throw new PersistenceException("Offset cannot be negative: {$offset}.");
        }

        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $softDeleteCol = $metadata->softDeleteColumn;

        $params = [];
        $counter = 0;
        $whereSql = $this->buildWhereConditions($metadata, $criteria, $params, $counter);

        $softDeleteSql = '';
        if ($softDeleteCol !== null && !$this->criteriaHasField($metadata, $criteria, $softDeleteCol)) {
            $safeSoftCol = SqlInjectionGuard::escapeIdentifier($softDeleteCol);
            $softDeleteSql = " AND ({$safeSoftCol} IS NULL OR {$safeSoftCol} = '' OR {$safeSoftCol} = '0')";
        }

        $sql = "SELECT * FROM {$table} WHERE 1=1{$softDeleteSql}{$whereSql}";

        if (!empty($orderBy)) {
            $orderParts = [];
            foreach ($orderBy as $field => $direction) {
                $col = $this->resolveColumnName($metadata, (string)$field);
                $safeField = SqlInjectionGuard::escapeIdentifier($col);
                $dir = strtoupper(trim((string)$direction));
                if ($dir !== 'ASC' && $dir !== 'DESC') {
                    throw new PersistenceException("Order direction must be ASC or DESC, got '{$direction}'.");
                }
                $orderParts[] = "{$safeField} {$dir}";
            }
            $sql .= " ORDER BY " . implode(', ', $orderParts);
        }

        if ($limit !== null) {
            $sql .= " LIMIT {$limit}";
            $offsetVal = $offset ?? 0;
            if ($offsetVal > 0) {
                $sql .= " OFFSET {$offsetVal}";
            }
        } elseif ($offset !== null && $offset > 0) {
            $sql .= " LIMIT -1 OFFSET {$offset}";
        }

        $startTime = microtime(true);
        try {
            $stmt = $this->connection->getPdo()->prepare($sql);
            if ($stmt !== false) {
                $stmt->execute($params);
                $rows = (array)$stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $rows = [];
            }
        } catch (\PDOException $e) {
            if ($softDeleteSql !== '' && str_contains(strtolower($e->getMessage()), 'no such column')) {
                $fallbackSql = "SELECT * FROM {$table} WHERE 1=1{$whereSql}";
                if (!empty($orderBy)) {
                    $fallbackSql .= " ORDER BY " . implode(', ', $orderParts);
                }
                if ($limit !== null) {
                    $fallbackSql .= " LIMIT {$limit}";
                    $offsetVal = $offset ?? 0;
                    if ($offsetVal > 0) {
                        $fallbackSql .= " OFFSET {$offsetVal}";
                    }
                } elseif ($offset !== null && $offset > 0) {
                    $fallbackSql .= " LIMIT -1 OFFSET {$offset}";
                }
                $fallbackStmt = $this->connection->getPdo()->prepare($fallbackSql);
                if ($fallbackStmt !== false) {
                    $fallbackStmt->execute($params);
                    $rows = (array)$fallbackStmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $rows = [];
                }
            } else {
                throw $e;
            }
        }

        $elapsedMs = (microtime(true) - $startTime) * 1000;
        if ($elapsedMs >= 100.0) {
            $container = \App\Core\Container::getInstance();
            if ($container->has(\App\Logging\Logger::class)) {
                $logger = $container->get(\App\Logging\Logger::class);
                if ($logger instanceof \App\Logging\Logger) {
                    $logger->warning(__('errors.slow_query'), [
                        'sql' => $sql,
                        'elapsed_ms' => round($elapsedMs, 2),
                    ]);
                }
            }
        }

        $entities = [];
        foreach ($rows as $row) {
            $entities[] = $this->hydrate($entityClass, (array)$row);
        }

        return $entities;
    }

    private function resolveColumnName(EntityMetadata $metadata, string $field): string
    {
        if (isset($metadata->columns[$field])) {
            return (string)($metadata->columns[$field]['name'] ?? $field);
        }

        foreach ($metadata->columns as $prop => $def) {
            if (($def['name'] ?? $prop) === $field) {
                return $field;
            }
        }

        if ($metadata->primaryKey !== null && ($field === $metadata->primaryKey || $field === 'id')) {
            return $metadata->primaryKey;
        }

        if ($metadata->softDeleteColumn !== null && $field === $metadata->softDeleteColumn) {
            return $metadata->softDeleteColumn;
        }

        throw new PersistenceException("Field '{$field}' is not a mapped column for entity {$metadata->entityClass}.");
    }

    private function buildWhereConditions(EntityMetadata $metadata, array $criteria, array &$params, int &$counter): string
    {
        $sql = '';

        foreach ($criteria as $field => $value) {
            if ($field === '$or') {
                if (!is_array($value) || empty($value)) {
                    continue;
                }
                $orGroups = [];
                foreach ($value as $groupCriteria) {
                    if (!is_array($groupCriteria) || empty($groupCriteria)) {
                        continue;
                    }
                    $groupSql = $this->buildWhereConditions($metadata, $groupCriteria, $params, $counter);
                    if (str_starts_with($groupSql, ' AND ')) {
                        $groupInner = substr($groupSql, 5);
                        $orGroups[] = "({$groupInner})";
                    }
                }
                if (!empty($orGroups)) {
                    $sql .= " AND (" . implode(' OR ', $orGroups) . ")";
                }
                continue;
            }

            $safeField = SqlInjectionGuard::escapeIdentifier($this->resolveColumnName($metadata, (string)$field));

            if ($value === null) {
                $sql .= " AND {$safeField} IS NULL";
                continue;
            }

            if (is_array($value) && isset($value['operator'])) {
                $op = strtoupper(trim((string)$value['operator']));
                if ($op === 'IS NULL') {
                    $sql .= " AND {$safeField} IS NULL";
                    continue;
                }
                if ($op === 'IS NOT NULL') {
                    $sql .= " AND {$safeField} IS NOT NULL";
                    continue;
                }
                if (!in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    throw new PersistenceException("Unsupported operator '{$op}' for field '{$field}'.");
                }
                $pName = 'p_' . $safeField . '_' . $counter++;
                $sql .= " AND {$safeField} {$op} :{$pName}";
                $params[$pName] = $value['value'] ?? null;
                continue;
            }

            if (is_array($value) && count($value) === 1 && !array_is_list($value)) {
                $rawOp = (string)key($value);
                $op = strtoupper(trim($rawOp));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'p_' . $safeField . '_' . $counter++;
                    $sql .= " AND {$safeField} {$op} :{$pName}";
                    $params[$pName] = current($value);
                    continue;
                }
            }

            if (is_array($value) && count($value) === 2 && array_is_list($value) && is_string($value[0])) {
                $op = strtoupper(trim($value[0]));
                if (in_array($op, ['=', '!=', '>', '>=', '<', '<=', 'LIKE', 'NOT LIKE'], true)) {
                    $pName = 'p_' . $safeField . '_' . $counter++;
                    $sql .= " AND {$safeField} {$op} :{$pName}";
                    $params[$pName] = $value[1];
                    continue;
                }
            }

            if (is_array($value)) {
                if (empty($value)) {
                    $sql .= " AND 1=0";
                } else {
                    $inKeys = [];
                    foreach (array_values($value) as $inVal) {
                        $pName = 'p_' . $safeField . '_' . $counter++;
                        $inKeys[] = ":{$pName}";
                        $params[$pName] = is_scalar($inVal) || $inVal === null ? $inVal : json_encode($inVal);
                    }
                    $sql .= " AND {$safeField} IN (" . implode(', ', $inKeys) . ")";
                }
                continue;
            }

            $pName = 'p_' . $safeField . '_' . $counter++;
            $sql .= " AND {$safeField} = :{$pName}";
            $params[$pName] = is_bool($value) ? ($value ? 1 : 0) : $value;
        }

        return $sql;
    }

    private function criteriaHasField(EntityMetadata $metadata, array $criteria, string $column): bool
    {
        $prop = $metadata->propertyForColumn($column);
        if (array_key_exists($column, $criteria)) {
            return true;
        }
        if ($prop !== null && array_key_exists($prop, $criteria)) {
            return true;
        }
        if (isset($criteria['$or']) && is_array($criteria['$or'])) {
            foreach ($criteria['$or'] as $sub) {
                if (is_array($sub) && $this->criteriaHasField($metadata, $sub, $column)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function executeInsert(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $metadata = $this->metadataFor($entity::class);
        $table = $metadata->table;
        $cols = [];
        $params = [];
        $values = [];

        $pkProp = $this->getPrimaryKeyProperty($ref, $metadata);

        foreach (array_keys($metadata->columns) as $propertyName) {
            $prop = $ref->getProperty($propertyName);

            if ($pkProp && $prop->getName() === $pkProp->getName() && $pkProp->getValue($entity) === null) {
                continue;
            }

            $colName = $metadata->columnForProperty($propertyName);
            $val = $prop->getValue($entity);

            if (is_bool($val)) {
                $val = $val ? 1 : 0;
            }

            $cols[] = $colName;
            $params[] = ":{$colName}";
            $values[$colName] = $val;
        }

        while (true) {
            $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $params) . ")";
            try {
                $stmt = $pdo->prepare($sql);
                if ($stmt !== false) {
                    $stmt->execute($values);
                }
                break;
            } catch (\PDOException $e) {
                if (preg_match('/(?:has no column named|no such column:?\s*(?:[a-zA-Z0-9_]+\.)?)\s*([a-zA-Z0-9_]+)/i', $e->getMessage(), $m) === 1) {
                    $missingCol = $m[1];
                    $idx = array_search($missingCol, $cols, true);
                    if ($idx !== false) {
                        unset($cols[$idx], $params[$idx], $values[$missingCol]);
                        $cols = array_values($cols);
                        $params = array_values($params);
                        continue;
                    }
                }
                throw $e;
            }
        }

        if ($pkProp && $pkProp->getValue($entity) === null) {
            $lastId = (int)$pdo->lastInsertId();
            if ($lastId > 0) {
                $pkProp->setValue($entity, $lastId);
            }
        }

        if ($pkProp && $pkProp->getValue($entity) !== null) {
            $this->identityMap[$entity::class][$pkProp->getValue($entity)] = $entity;
        }
    }

    private function executeUpdate(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $metadata = $this->metadataFor($entity::class);
        $table = $metadata->table;
        $pkProp = $this->getPrimaryKeyProperty($ref, $metadata);
        $versionProp = $this->getVersionProperty($ref, $metadata);

        if (!$pkProp) {
            throw new PersistenceException(__('errors.missing_primary_key'));
        }

        $id = $pkProp->getValue($entity);
        $sets = [];
        $values = ['_id' => $id];

        $currentVersion = 0;
        if ($versionProp) {
            $currentVersion = (int)$versionProp->getValue($entity);
            $values['_version'] = $currentVersion;
        }

        foreach (array_keys($metadata->columns) as $propertyName) {
            $prop = $ref->getProperty($propertyName);

            if ($prop->getName() === $pkProp->getName()) {
                continue;
            }

            $colName = $metadata->columnForProperty($propertyName);
            $val = $prop->getValue($entity);

            if ($versionProp && $propertyName === $versionProp->getName()) {
                $val = $currentVersion + 1;
                $versionProp->setValue($entity, $val);
            }

            if (is_bool($val)) {
                $val = $val ? 1 : 0;
            }

            $sets[] = "{$colName} = :{$colName}";
            $values[$colName] = $val;
        }

        $primaryKeyColumn = $metadata->columnForProperty($pkProp->getName());
        $rowCount = 0;
        while (true) {
            $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE {$primaryKeyColumn} = :_id";

            if ($versionProp) {
                $versionColumn = $metadata->columnForProperty($versionProp->getName());
                $sql .= " AND {$versionColumn} = :_version";
            }

            try {
                $stmt = $pdo->prepare($sql);
                if ($stmt === false) {
                    return;
                }
                $stmt->execute($values);
                $rowCount = (int)$stmt->rowCount();
                break;
            } catch (\PDOException $e) {
                if (preg_match('/(?:has no column named|no such column:?\s*(?:[a-zA-Z0-9_]+\.)?)\s*([a-zA-Z0-9_]+)/i', $e->getMessage(), $m) === 1) {
                    $missingCol = $m[1];
                    $found = false;
                    foreach ($sets as $k => $setExpr) {
                        if (str_starts_with($setExpr, "{$missingCol} =")) {
                            unset($sets[$k], $values[$missingCol]);
                            $found = true;
                            break;
                        }
                    }
                    if ($found) {
                        $sets = array_values($sets);
                        continue;
                    }
                }
                throw $e;
            }
        }

        if ($versionProp && $rowCount === 0) {
            throw new PersistenceException(__('errors.optimistic_lock_conflict'));
        }
    }

    private function executeDelete(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $metadata = $this->metadataFor($entity::class);
        $table = $metadata->table;
        $pkProp = $this->getPrimaryKeyProperty($ref, $metadata);
        $softCol = $metadata->softDeleteColumn;

        if ($pkProp) {
            $id = $pkProp->getValue($entity);
            if ($id !== null) {
                unset($this->identityMap[$entity::class][$id]);
            }
            $primaryKeyColumn = $metadata->columnForProperty($pkProp->getName());

            if ($softCol !== null) {
                $now = date('Y-m-d H:i:s');
                $stmt = $pdo->prepare("UPDATE {$table} SET {$softCol} = :{$softCol} WHERE {$primaryKeyColumn} = :{$primaryKeyColumn}");
                if ($stmt !== false) {
                    $stmt->execute([$softCol => $now, $primaryKeyColumn => $id]);
                }
            } else {
                $stmt = $pdo->prepare("DELETE FROM {$table} WHERE {$primaryKeyColumn} = :{$primaryKeyColumn}");
                if ($stmt !== false) {
                    $stmt->execute([$primaryKeyColumn => $id]);
                }
            }
            return;
        }

        $where = [];
        $values = [];
        foreach (array_keys($metadata->columns) as $propertyName) {
            $prop = $ref->getProperty($propertyName);
            $colName = $metadata->columnForProperty($propertyName);
            $val = $prop->getValue($entity);
            if ($val !== null && $val !== '') {
                $where[] = "{$colName} = :{$colName}";
                $values[$colName] = is_bool($val) ? ($val ? 1 : 0) : $val;
            }
        }

        if (!empty($where)) {
            $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $where);
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $stmt->execute($values);
            }
        }
    }

    private function hydrate(string $entityClass, array $row): object
    {
        $ref = $this->getReflectionByClass($entityClass);
        $metadata = $this->metadataFor($entityClass);
        $pkProp = $this->getPrimaryKeyProperty($ref, $metadata);
        $pkColumn = $pkProp ? $metadata->columnForProperty($pkProp->getName()) : null;

        $idVal = ($pkColumn !== null && array_key_exists($pkColumn, $row)) ? $row[$pkColumn] : null;

        if ($idVal !== null && isset($this->identityMap[$entityClass][$idVal])) {
            $instance = $this->identityMap[$entityClass][$idVal];
        } else {
            $instance = $ref->newInstanceWithoutConstructor();
        }

        foreach ($metadata->columns as $propertyName => $definition) {
            $prop = $ref->getProperty((string)$propertyName);
            $columnName = (string)($definition['name'] ?? $propertyName);
            if (array_key_exists($columnName, $row)) {
                $val = $row[$columnName];
                $type = $prop->getType();
                if ($type instanceof \ReflectionNamedType && $type->getName() === 'bool') {
                    $val = (bool)$val;
                } elseif ($type instanceof \ReflectionNamedType && $type->getName() === 'int' && $val !== null) {
                    $val = (int)$val;
                }
                $prop->setValue($instance, $val);
            }
        }

        if ($idVal !== null) {
            $this->identityMap[$entityClass][$idVal] = $instance;
        }

        return $instance;
    }

    private function getReflection(object $entity): ReflectionClass
    {
        return $this->getReflectionByClass(get_class($entity));
    }

    private function getReflectionByClass(string $className): ReflectionClass
    {
        if (!class_exists($className)) {
            throw new \InvalidArgumentException("Entity class '{$className}' does not exist.");
        }
        if (!isset(self::$reflectionCache[$className])) {
            self::$reflectionCache[$className] = new ReflectionClass($className);
        }

        return self::$reflectionCache[$className];
    }

    private function metadataFor(string $entityClass): EntityMetadata
    {
        return $this->metadataRegistry->get($entityClass);
    }

    private function getPrimaryKeyProperty(ReflectionClass $ref, EntityMetadata $metadata): ?ReflectionProperty
    {
        if ($metadata->primaryKey !== null && $ref->hasProperty($metadata->primaryKey)) {
            return $ref->getProperty($metadata->primaryKey);
        }

        return null;
    }

    private function getVersionProperty(ReflectionClass $ref, EntityMetadata $metadata): ?ReflectionProperty
    {
        if ($metadata->versionProperty !== null && $ref->hasProperty($metadata->versionProperty)) {
            return $ref->getProperty($metadata->versionProperty);
        }

        return null;
    }
}
