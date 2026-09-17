<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface EntityStoreInterface
{
    public function persist(object $entity): void;

    public function remove(object $entity): void;

    public function save(object $entity): void;

    public function delete(object $entity): void;

    public function flush(): void;

    public function find(string $entityClass, mixed $id): ?object;

    public function findOneBy(string $entityClass, array $criteria = []): ?object;

    public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array;

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array;

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void;

    public function count(string $entityClass, array $criteria = []): int;

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array;

    public function findLatestGroupedWithUser(string $entityClass, string $groupField, array $parentIds, string $userField = 'user_id'): array;

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array;

    public function exists(string $entityClass, array $criteria = []): bool;

    public function sum(string $entityClass, string $field, array $criteria = []): int|float;

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int;

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int;

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int;

    public function deleteWhere(string $entityClass, array $criteria = []): int;

    public function transactional(callable $operation): mixed;

    public function clear(): void;

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void;

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array;

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int;

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void;

    public function tableFindOne(string $table, array $criteria = []): ?array;

    public function tableFind(string $table, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array;

    public function tableDelete(string $table, array $criteria = []): int;
 
    public function query(string $table, ?string $alias = null): QueryBuilderInterface;

    public function batchInsert(string $table, array $rows): int;
}
