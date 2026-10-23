<?php

declare(strict_types=1);

namespace App\Database;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\TransactionPortInterface;
use App\Database\Query\QueryBuilder;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use Throwable;

class EntityManager implements EntityStoreInterface, TransactionPortInterface
{
    private Connection $connection;
    private EntityMetadataRegistry $metadataRegistry;
    private UnitOfWork $unitOfWork;
    private CriteriaCompiler $criteriaCompiler;
    private Hydrator $hydrator;
    private TableGateway $tableGateway;
    private EntityPersister $persister;
    private EntityReader $reader;

    public function __construct(?Connection $connection = null, ?EntityMetadataRegistry $metadataRegistry = null)
    {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif (\App\Core\Container::getInstance()->has(Connection::class)) {
            $this->connection = \App\Core\Container::getInstance()->get(Connection::class);
        } elseif (Connection::getSharedInstance() !== null) {
            $this->connection = Connection::getSharedInstance();
        } else {
            $this->connection = new Connection();
        }

        $this->metadataRegistry = $metadataRegistry ?? new EntityMetadataRegistry();
        $this->unitOfWork = new UnitOfWork();
        $this->criteriaCompiler = new CriteriaCompiler();
        $this->hydrator = new Hydrator($this->unitOfWork);
        $this->tableGateway = new TableGateway($this->connection);
        $this->persister = new EntityPersister(
            $this->connection,
            $this->metadataRegistry,
            $this->unitOfWork,
            $this->criteriaCompiler
        );
        $this->reader = new EntityReader(
            $this->connection,
            $this->metadataRegistry,
            $this->criteriaCompiler,
            $this->hydrator
        );
    }

    public function clearIdentityMap(): void
    {
        $this->unitOfWork->clearIdentityMap();
    }

    public function clear(): void
    {
        $this->unitOfWork->clear();
    }

    public function getConnection(): Connection
    {
        return $this->connection;
    }

    public function getUnitOfWork(): UnitOfWork
    {
        return $this->unitOfWork;
    }

    public function getMetadataRegistry(): EntityMetadataRegistry
    {
        return $this->metadataRegistry;
    }

    public function query(string $table, ?string $alias = null): QueryBuilder
    {
        return $this->tableGateway->query($table, $alias);
    }

    public function batchInsert(string $table, array $rows): int
    {
        return $this->tableGateway->batchInsert($table, $rows);
    }

    public function persist(object $entity): void
    {
        $metadata = $this->metadataRegistry->get($entity::class);
        $id = $this->unitOfWork->getEntityId($entity, $metadata);

        if ($id === null || $id === 0 || $id === '') {
            $this->unitOfWork->scheduleInsert($entity);
        } else {
            $existing = $this->find($entity::class, $id);
            if ($existing === null) {
                $this->unitOfWork->scheduleInsert($entity);
            } else {
                $this->unitOfWork->scheduleUpdate($entity);
            }
        }
    }

    public function remove(object $entity): void
    {
        $this->unitOfWork->scheduleDelete($entity);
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
        $this->persister->flush();
    }

    public function find(string $entityClass, mixed $id): ?object
    {
        $cached = $this->unitOfWork->getIdentity($entityClass, $id);
        if ($cached !== null) {
            return $cached;
        }

        $metadata = $this->metadataRegistry->get($entityClass);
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

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return $this->reader->findBy($entityClass, $criteria, $orderBy, $limit, $offset);
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        return $this->reader->count($entityClass, $criteria);
    }

    public function countDistinct(string $entityClass, string $column, array $criteria = []): int
    {
        return $this->reader->countDistinct($entityClass, $column, $criteria);
    }

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return $this->reader->exists($entityClass, $criteria);
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
    {
        return $this->reader->sum($entityClass, $field, $criteria);
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        return $this->reader->countGroupedBy($entityClass, $groupByField, $criteria);
    }

    public function findLatestGroupedWithUser(
        string $entityClass,
        string $groupField,
        array $parentIds,
        string $userField = 'user_id'
    ): array {
        return $this->reader->findLatestGroupedWithUser($entityClass, $groupField, $parentIds, $userField);
    }

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        return $this->reader->pluck($entityClass, $column, $criteria, $orderBy, $limit);
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
        $this->reader->chunk($entityClass, $chunkSize, $callback, $criteria);
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return $this->persister->increment($entityClass, $field, $amount, $criteria);
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return $this->persister->decrement($entityClass, $field, $amount, $criteria);
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        return $this->persister->updateWhere($entityClass, $values, $criteria);
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        return $this->persister->deleteWhere($entityClass, $criteria);
    }

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
    {
        $this->tableGateway->syncPivot($table, $foreignKey, $foreignId, $relatedKey, $relatedIds);
    }

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
    {
        return $this->tableGateway->getPivotColumn($table, $foreignKey, $foreignId, $valueColumn);
    }

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
    {
        return $this->tableGateway->deletePivot($table, $foreignKey, $foreignId);
    }

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void
    {
        $this->tableGateway->tableUpsert($table, $data, $uniqueKeys);
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        return $this->tableGateway->tableFindOne($table, $criteria);
    }

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return $this->tableGateway->tableFind($table, $criteria, $orderBy, $limit, $offset);
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        return $this->tableGateway->tableDelete($table, $criteria);
    }

    public function optimizeDatabase(): void
    {
        $this->tableGateway->optimizeDatabase();
    }

    public function hasTable(string $table): bool
    {
        return $this->tableGateway->hasTable($table);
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
        } catch (Throwable $exception) {
            if (!$alreadyInTransaction && $this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            $this->clear();
            throw $exception;
        }
    }
}
