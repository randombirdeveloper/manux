<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface RepositoryInterface
{
    public function find(int $id): ?object;
    public function findAll(): array;
    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;
    public function findOneBy(array $criteria): ?object;
    public function save(object $entity): void;
    public function delete(object $entity): void;
}

