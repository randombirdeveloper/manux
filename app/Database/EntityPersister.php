<?php

declare(strict_types=1);

namespace App\Database;

use App\Exceptions\PersistenceException;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use BackedEnum;
use PDO;
use PDOException;
use Throwable;

class EntityPersister
{
    private EntityBulkPersister $bulkPersister;

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityMetadataRegistry $metadataRegistry,
        private readonly UnitOfWork $unitOfWork,
        private readonly CriteriaCompiler $criteriaCompiler,
        ?EntityBulkPersister $bulkPersister = null
    ) {
        $this->bulkPersister = $bulkPersister ?? new EntityBulkPersister($connection, $metadataRegistry, $unitOfWork, $criteriaCompiler);
    }

    public function flush(): void
    {
        $pdo = $this->connection->getPdo();
        $inTransactionAlready = $this->connection->inTransaction();

        if (!$inTransactionAlready) {
            $this->connection->beginTransaction();
        }

        try {
            foreach ($this->unitOfWork->getPendingInserts() as $entity) {
                $this->executeInsert($pdo, $entity);
            }

            foreach ($this->unitOfWork->getPendingUpdates() as $entity) {
                $this->executeUpdate($pdo, $entity);
            }

            foreach ($this->unitOfWork->getPendingDeletes() as $entity) {
                $this->executeDelete($pdo, $entity);
            }

            if (!$inTransactionAlready) {
                $this->connection->commit();
            }

            $this->unitOfWork->clearPending();
        } catch (Throwable $e) {
            if (!$inTransactionAlready && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $e;
        }
    }

    public function executeInsert(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->unitOfWork->getReflection($entity);
        $metadata = $this->metadataRegistry->get($entity::class);
        $table = $metadata->table;
        $cols = [];
        $params = [];
        $values = [];

        $pkProp = $this->unitOfWork->getPrimaryKeyProperty($ref, $metadata);

        foreach (array_keys($metadata->columns) as $propertyName) {
            $prop = $ref->getProperty($propertyName);

            if ($pkProp && $prop->getName() === $pkProp->getName() && $pkProp->getValue($entity) === null) {
                continue;
            }

            $colName = $metadata->columnForProperty($propertyName);
            $val = $prop->getValue($entity);

            if (is_bool($val)) {
                $val = $val ? 1 : 0;
            } elseif ($val instanceof BackedEnum) {
                $val = $val->value;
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
            } catch (PDOException $e) {
                if (preg_match('/(?:has no column named|no such column:?\s*(?:[a-zA-Z0-9_]+\.)?|Unknown column\s+[\'`]?)\s*([a-zA-Z0-9_]+)/i', $e->getMessage(), $m) === 1) {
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
            $this->unitOfWork->setIdentity($entity::class, $pkProp->getValue($entity), $entity);
        }
    }

    public function executeUpdate(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->unitOfWork->getReflection($entity);
        $metadata = $this->metadataRegistry->get($entity::class);
        $table = $metadata->table;
        $pkProp = $this->unitOfWork->getPrimaryKeyProperty($ref, $metadata);
        $versionProp = $this->unitOfWork->getVersionProperty($ref, $metadata);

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
            } elseif ($val instanceof BackedEnum) {
                $val = $val->value;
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
            } catch (PDOException $e) {
                if (preg_match('/(?:has no column named|no such column:?\s*(?:[a-zA-Z0-9_]+\.)?|Unknown column\s+[\'`]?)\s*([a-zA-Z0-9_]+)/i', $e->getMessage(), $m) === 1) {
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

    public function executeDelete(PDO|MemoryPdo $pdo, object $entity): void
    {
        $ref = $this->unitOfWork->getReflection($entity);
        $metadata = $this->metadataRegistry->get($entity::class);
        $table = $metadata->table;
        $pkProp = $this->unitOfWork->getPrimaryKeyProperty($ref, $metadata);
        $softCol = $metadata->softDeleteColumn;

        if ($pkProp) {
            $id = $pkProp->getValue($entity);
            if ($id !== null) {
                $this->unitOfWork->removeIdentity($entity::class, $id);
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

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        return $this->bulkPersister->updateWhere($entityClass, $values, $criteria);
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        return $this->bulkPersister->deleteWhere($entityClass, $criteria);
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return $this->bulkPersister->increment($entityClass, $field, $amount, $criteria);
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return $this->bulkPersister->decrement($entityClass, $field, $amount, $criteria);
    }
}
