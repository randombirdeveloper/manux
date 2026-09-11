<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;

final class NullEntityStore implements EntityStoreInterface
{
    public function persist(object $entity): void
    {
    }

    public function remove(object $entity): void
    {
    }

    public function save(object $entity): void
    {
    }

    public function delete(object $entity): void
    {
    }

    public function flush(): void
    {
    }

    public function find(string $entityClass, mixed $id): ?object
    {
        return null;
    }

    public function findOneBy(string $entityClass, array $criteria = []): ?object
    {
        return null;
    }

    public function findAll(string $entityClass, array $criteria = [], array $orderBy = []): array
    {
        return [];
    }

    public function findBy(string $entityClass, array $criteria = [], array $orderBy = [], ?int $limit = null, ?int $offset = null): array
    {
        return [];
    }

    public function chunk(string $entityClass, int $chunkSize, callable $callback, array $criteria = []): void
    {
    }

    public function count(string $entityClass, array $criteria = []): int
    {
        return 0;
    }

    public function exists(string $entityClass, array $criteria = []): bool
    {
        return false;
    }

    public function countGroupedBy(string $entityClass, string $groupByField, array $criteria = []): array
    {
        return [];
    }

    public function findLatestGroupedWithUser(string $entityClass, string $groupField, array $parentIds, string $userField = 'user_id'): array
    {
        return [];
    }

    public function pluck(string $entityClass, string $column, array $criteria = [], array $orderBy = [], ?int $limit = null): array
    {
        return [];
    }

    public function sum(string $entityClass, string $field, array $criteria = []): int
    {
        return 0;
    }

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return 0;
    }

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int
    {
        return 0;
    }

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int
    {
        return 0;
    }

    public function deleteWhere(string $entityClass, array $criteria = []): int
    {
        return 0;
    }

    public function transactional(callable $operation): mixed
    {
        return $operation();
    }

    public function clear(): void
    {
    }

    public function syncPivot(string $table, string $foreignKey, int|string $foreignId, string $relatedKey, array $relatedIds): void
    {
    }

    public function getPivotColumn(string $table, string $foreignKey, int|string $foreignId, string $valueColumn): array
    {
        return [];
    }

    public function deletePivot(string $table, string $foreignKey, int|string $foreignId): int
    {
        return 0;
    }

    public function tableUpsert(string $table, array $data, array $uniqueKeys): void
    {
    }

    public function tableFindOne(string $table, array $criteria = []): ?array
    {
        return null;
    }

    public function tableDelete(string $table, array $criteria = []): int
    {
        return 0;
    }
}
