<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\ThreadPrefix;
use App\Domain\Repositories\RepositoryInterface;

interface ThreadPrefixRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?object;

    public function findAll(): array;

    public function findActive(): array;

    public function findForCategory(int $categoryId, ?int $roleId = null): array;

    public function findBySlug(string $slug): ?ThreadPrefix;

    public function save(object $prefix): void;

    public function saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []): void;

    public function delete(object $prefix): void;

    public function getCategoryIds(int $prefixId): array;

    public function getRoleIds(int $prefixId): array;

    public function syncCategories(int $prefixId, array $categoryIds): void;
}
