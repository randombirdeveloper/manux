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

    public function exists(string $entityClass, array $criteria = []): bool;

    public function sum(string $entityClass, string $field, array $criteria = []): int|float;

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int;

    public function deleteWhere(string $entityClass, array $criteria = []): int;

    public function transactional(callable $operation): mixed;

    public function clear(): void;
}
