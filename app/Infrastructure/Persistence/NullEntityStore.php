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

    public function sum(string $entityClass, string $field, array $criteria = []): int|float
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
}
