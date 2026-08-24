<?php

declare(strict_types=1);

namespace App\Database;

require_once __DIR__ . '/Attributes/Attributes.php';

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Version;
use App\Exceptions\PersistenceException;
use App\Security\SqlInjectionGuard;
use PDO;
use ReflectionClass;
use ReflectionProperty;

class EntityManager
{
    private static array $reflectionCache = [];
    private Connection $connection;
    private array $pendingInserts = [];
    private array $pendingUpdates = [];
    private array $pendingDeletes = [];

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function persist(object $entity): void
    {
        $ref = $this->getReflection($entity);
        $primaryKey = $this->getPrimaryKeyProperty($ref);
        $id = $primaryKey ? $primaryKey->getValue($entity) : null;

        if ($id === null) {
            $this->pendingInserts[] = $entity;
        } else {
            $this->pendingUpdates[] = $entity;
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
        return $this->findOneBy($entityClass, ['id' => $id]);
    }

    public function findOneBy(string $entityClass, array $criteria = []): ?object
    {
        $results = $this->findBy($entityClass, $criteria, [], 1);
        return $results[0] ?? null;
    }

    public function findAll(string $entityClass): array
    {
        return $this->findBy($entityClass, []);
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
        $table = SqlInjectionGuard::escapeIdentifier($this->getTableName($ref));
        $softDeleteCol = $this->getSoftDeleteColumn($ref);

        $sql = "SELECT * FROM {$table} WHERE 1=1";
        $params = [];

        if ($softDeleteCol !== null) {
            $sql .= " AND {$softDeleteCol} IS NULL";
        }

        foreach ($criteria as $field => $value) {
            $safeField = SqlInjectionGuard::escapeIdentifier((string)$field);
            $sql .= " AND {$safeField} = :{$safeField}";
            $params[$safeField] = $value;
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

        $stmt = $this->connection->getPdo()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $entities = [];
        foreach ($rows as $row) {
            $entities[] = $this->hydrate($entityClass, $row);
        }

        return $entities;
    }

    private function executeInsert(object $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $table = $this->getTableName($ref);
        $cols = [];
        $params = [];
        $values = [];

        $pkProp = $this->getPrimaryKeyProperty($ref);

        foreach ($ref->getProperties() as $prop) {
            if ($pkProp && $prop->getName() === $pkProp->getName()) {
                continue;
            }

            $colName = $prop->getName();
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
        $stmt->execute($values);

        if ($pkProp) {
            $lastId = (int)$pdo->lastInsertId();
            if ($lastId > 0) {
                $pkProp->setValue($entity, $lastId);
            }
        }
    }

    private function executeUpdate(object $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $table = $this->getTableName($ref);
        $pkProp = $this->getPrimaryKeyProperty($ref);
        $versionProp = $this->getVersionProperty($ref);

        if (!$pkProp) {
            throw new PersistenceException(__('errors.missing_primary_key'));
        }

        $id = $pkProp->getValue($entity);
        $sets = [];
        $values = ['_id' => $id];

        if ($versionProp) {
            $currentVersion = (int)$versionProp->getValue($entity);
            $values['_version'] = $currentVersion;
        }

        foreach ($ref->getProperties() as $prop) {
            if ($prop->getName() === $pkProp->getName()) {
                continue;
            }

            $colName = $prop->getName();
            $val = $prop->getValue($entity);

            if ($versionProp && $prop->getName() === $versionProp->getName()) {
                $val = $currentVersion + 1;
                $versionProp->setValue($entity, $val);
            }

            if (is_bool($val)) {
                $val = $val ? 1 : 0;
            }

            $sets[] = "{$colName} = :{$colName}";
            $values[$colName] = $val;
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE id = :_id";

        if ($versionProp) {
            $sql .= " AND version = :_version";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);

        if ($versionProp && $stmt->rowCount() === 0) {
            throw new PersistenceException(__('errors.optimistic_lock_conflict'));
        }
    }

    private function executeDelete(object $pdo, object $entity): void
    {
        $ref = $this->getReflection($entity);
        $table = $this->getTableName($ref);
        $pkProp = $this->getPrimaryKeyProperty($ref);
        $softCol = $this->getSoftDeleteColumn($ref);

        if (!$pkProp) {
            return;
        }

        $id = $pkProp->getValue($entity);

        if ($softCol !== null) {
            $now = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("UPDATE {$table} SET {$softCol} = :{$softCol} WHERE id = :id");
            $stmt->execute([$softCol => $now, 'id' => $id]);
        } else {
            $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id = :id");
            $stmt->execute(['id' => $id]);
        }
    }

    private function hydrate(string $entityClass, array $row): object
    {
        $ref = $this->getReflectionByClass($entityClass);
        $instance = $ref->newInstanceWithoutConstructor();

        foreach ($ref->getProperties() as $prop) {
            $name = $prop->getName();
            if (array_key_exists($name, $row)) {
                $val = $row[$name];
                $type = $prop->getType();
                if ($type && $type->getName() === 'bool') {
                    $val = (bool)$val;
                } elseif ($type && $type->getName() === 'int' && $val !== null) {
                    $val = (int)$val;
                }
                $prop->setValue($instance, $val);
            }
        }

        return $instance;
    }

    private function getReflection(object $entity): ReflectionClass
    {
        return $this->getReflectionByClass(get_class($entity));
    }

    private function getReflectionByClass(string $className): ReflectionClass
    {
        if (!isset(self::$reflectionCache[$className])) {
            self::$reflectionCache[$className] = new ReflectionClass($className);
        }

        return self::$reflectionCache[$className];
    }

    private function getTableName(ReflectionClass $ref): string
    {
        $attrs = $ref->getAttributes(Entity::class);
        if (!empty($attrs)) {
            $entityAttr = $attrs[0]->newInstance();
            if (!empty($entityAttr->table)) {
                return $entityAttr->table;
            }
        }

        return strtolower($ref->getShortName()) . 's';
    }

    private function getPrimaryKeyProperty(ReflectionClass $ref): ?ReflectionProperty
    {
        foreach ($ref->getProperties() as $prop) {
            if (!empty($prop->getAttributes(PrimaryKey::class)) || $prop->getName() === 'id') {
                return $prop;
            }
        }
        return null;
    }

    private function getVersionProperty(ReflectionClass $ref): ?ReflectionProperty
    {
        foreach ($ref->getProperties() as $prop) {
            if (!empty($prop->getAttributes(Version::class))) {
                return $prop;
            }
        }
        return null;
    }

    private function getSoftDeleteColumn(ReflectionClass $ref): ?string
    {
        $attrs = $ref->getAttributes(SoftDeletable::class);
        if (!empty($attrs)) {
            $softAttr = $attrs[0]->newInstance();
            return $softAttr->column;
        }
        return null;
    }
}

