<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface EntityReaderPortInterface
{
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
}
