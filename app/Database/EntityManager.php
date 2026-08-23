<?php

declare(strict_types=1);

namespace App\Database;

require_once __DIR__ . '/Attributes/Attributes.php';

use App\Database\Attributes\Column;
use App\Database\Attributes\Entity;
use App\Database\Attributes\PrimaryKey;
use App\Database\Attributes\SoftDeletable;
use App\Database\Attributes\Version;
use PDO;
use ReflectionClass;

class EntityManager
{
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
        $ref = new ReflectionClass($entity);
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
            // Process Inserts
            foreach ($this->pendingInserts as $entity) {
                $this->executeInsert($pdo, $entity);
            }

            // Process Updates
            foreach ($this->pendingUpdates as $entity) {
                $this->executeUpdate($pdo, $entity);
            }

            // Process Deletes (Soft delete or hard delete)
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

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        $ref = new ReflectionClass($entityClass);
        $table = $this->getTableName($ref);
        $softDeleteCol = $this->getSoftDeleteColumn($ref);

        $sql = "SELECT * FROM {$table} WHERE 1=1";
        $params = [];

        if ($softDeleteCol !== null) {
            $sql .= " AND {$softDeleteCol} IS NULL";
        }

        foreach ($criteria as $field => $value) {
            $sql .= " AND {$field} = :{$field}";
            $params[$field] = $value;
        }

        if (!empty($orderBy)) {
            $orderParts = [];
            foreach ($orderBy as $field => $direction) {
                $dir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
                $orderParts[] = "{$field} {$dir}";
            }
            $sql .= " ORDER BY " . implode(', ', $orderParts);
        }

        if ($limit !== null) {
            $sql .= " LIMIT {$limit}";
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
        $ref = new ReflectionClass($entity);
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
        $ref = new ReflectionClass($entity);
        $table = $this->getTableName($ref);
        $pkProp = $this->getPrimaryKeyProperty($ref);
        $versionProp = $this->getVersionProperty($ref);

        if (!$pkProp) {
            throw new \Exception("Cannot update entity without primary key");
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
            throw new \Exception("Optimistic locking conflict: Entity {$table}#{$id} was modified by another transaction.");
        }
    }

    private function executeDelete(object $pdo, object $entity): void
    {
        $ref = new ReflectionClass($entity);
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
        $ref = new ReflectionClass($entityClass);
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

    private function getTableName(ReflectionClass $ref): string
    {
        $attrs = $ref->getAttributes(Entity::class);
        if (!empty($attrs)) {
            /** @var Entity $entityAttr */
            $entityAttr = $attrs[0]->newInstance();
            if (!empty($entityAttr->table)) {
                return $entityAttr->table;
            }
        }

        return strtolower($ref->getShortName()) . 's';
    }

    private function getPrimaryKeyProperty(ReflectionClass $ref): ?\ReflectionProperty
    {
        foreach ($ref->getProperties() as $prop) {
            if (!empty($prop->getAttributes(PrimaryKey::class)) || $prop->getName() === 'id') {
                return $prop;
            }
        }
        return null;
    }

    private function getVersionProperty(ReflectionClass $ref): ?\ReflectionProperty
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
            /** @var SoftDeletable $softAttr */
            $softAttr = $attrs[0]->newInstance();
            return $softAttr->column;
        }
        return null;
    }
}
