<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

interface TagRepositoryInterface
{
    public function find(int $id): ?object;

    public function findAll(): array;

    public function findBySlug(string $slug): ?object;

    public function findPopular(int $limit = 20): array;

    public function save(object $tag): void;

    public function delete(object $tag): void;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;
}
