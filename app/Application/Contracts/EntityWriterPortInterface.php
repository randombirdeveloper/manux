<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface EntityWriterPortInterface
{
    public function persist(object $entity): void;

    public function remove(object $entity): void;

    public function save(object $entity): void;

    public function delete(object $entity): void;

    public function flush(): void;

    public function increment(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int;

    public function decrement(string $entityClass, string $field, int|float $amount = 1, array $criteria = []): int;

    public function updateWhere(string $entityClass, array $values, array $criteria = []): int;

    public function deleteWhere(string $entityClass, array $criteria = []): int;

    public function transactional(callable $operation): mixed;

    public function clear(): void;
}
