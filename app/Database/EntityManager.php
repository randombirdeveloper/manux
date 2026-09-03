<?php

declare(strict_types=1);

namespace App\Database;

use App\Application\Contracts\EntityStoreInterface;
use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadata;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Security\SqlInjectionGuard;
use PDO;
use ReflectionClass;
use ReflectionProperty;

class EntityManager implements EntityStoreInterface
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

        $sql = "SELECT COUNT(*) FROM {$table} WHERE 1=1";
        $params = [];

        if ($softDeleteCol !== null) {
            $sql .= " AND ({$softDeleteCol} IS NULL OR {$softDeleteCol} = '' OR {$softDeleteCol} = '0')";
        }

        foreach ($criteria as $field => $value) {
            $safeField = SqlInjectionGuard::escapeIdentifier((string)$field);
            $paramName = 'p_' . preg_replace('/[^a-zA-Z0-9_]/', '', (string)$field);
            if (is_array($value) && isset($value['operator'], $value['value'])) {
                $op = in_array($value['operator'], ['>=', '<=', '>', '<', '!=', '='], true) ? $value['operator'] : '=';
                $sql .= " AND {$safeField} {$op} :{$paramName}";
                $params[$paramName] = $value['value'];
            } elseif (is_array($value)) {
                if (empty($value)) {
                    $sql .= " AND 1=0";
                } else {
                    $inKeys = [];
                    foreach (array_values($value) as $idx => $inVal) {
                        $inKey = "{$paramName}_{$idx}";
                        $inKeys[] = ":{$inKey}";
                        $params[$inKey] = is_scalar($inVal) || $inVal === null ? $inVal : json_encode($inVal);
                    }
                    $sql .= " AND {$safeField} IN (" . implode(', ', $inKeys) . ")";
                }
            } else {
                $sql .= " AND {$safeField} = :{$paramName}";
                $params[$paramName] = $value;
            }
        }

        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($params);
            return (int)$stmt->fetchColumn();
        }

        return 0;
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

        $ref = $this->getReflectionByClass($entityClass);
        $metadata = $this->metadataFor($entityClass);
        $table = SqlInjectionGuard::escapeIdentifier($metadata->table);
        $softDeleteCol = $metadata->softDeleteColumn;

        $sql = "SELECT * FROM {$table} WHERE 1=1";
        $params = [];

        if ($softDeleteCol !== null) {
            $sql .= " AND ({$softDeleteCol} IS NULL OR {$softDeleteCol} = '' OR {$softDeleteCol} = '0')";
        }

        foreach ($criteria as $field => $value) {
            $safeField = SqlInjectionGuard::escapeIdentifier((string)$field);
            $paramName = 'p_' . preg_replace('/[^a-zA-Z0-9_]/', '', (string)$field);
            if (is_array($value) && isset($value['operator'], $value['value'])) {
                $op = in_array($value['operator'], ['>=', '<=', '>', '<', '!=', '='], true) ? $value['operator'] : '=';
                $sql .= " AND {$safeField} {$op} :{$paramName}";
                $params[$paramName] = $value['value'];
            } elseif (is_array($value)) {
                if (empty($value)) {
                    $sql .= " AND 1=0";
                } else {
                    $inKeys = [];
                    foreach (array_values($value) as $idx => $inVal) {
                        $inKey = "{$paramName}_{$idx}";
                        $inKeys[] = ":{$inKey}";
                        $params[$inKey] = is_scalar($inVal) || $inVal === null ? $inVal : json_encode($inVal);
                    }
                    $sql .= " AND {$safeField} IN (" . implode(', ', $inKeys) . ")";
                }
            } else {
                $sql .= " AND {$safeField} = :{$paramName}";
                $params[$paramName] = $value;
            }
        }

        if (!empty($orderBy)) {
            $orderParts = [];
            foreach ($orderBy as $field => $direction) {
                $safeField = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$field);
                $dir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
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
        }

        $startTime = microtime(true);
        $stmt = $this->connection->getPdo()->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($params);
            $rows = (array)$stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = [];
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

        $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $params) . ")";
        $stmt = $pdo->prepare($sql);
        if ($stmt !== false) {
            $stmt->execute($values);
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
        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE {$primaryKeyColumn} = :_id";

        if ($versionProp) {
            $versionColumn = $metadata->columnForProperty($versionProp->getName());
            $sql .= " AND {$versionColumn} = :_version";
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt === false) {
            return;
        }
        $stmt->execute($values);

        if ($versionProp && $stmt->rowCount() === 0) {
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
        assert(class_exists($className));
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
