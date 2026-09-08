<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

interface ThreadPrefixRepositoryInterface
{
    public function find(int $id): ?object;

    public function findAll(): array;

    public function findActive(): array;

    public function findForCategory(int $categoryId, ?int $roleId = null): array;

    public function save(object $prefix): void;

    public function delete(object $prefix): void;

    public function getCategoryIds(int $prefixId): array;

    public function syncCategories(int $prefixId, array $categoryIds): void;
}
