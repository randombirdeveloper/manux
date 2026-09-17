<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogCategory;

interface BlogCategoryRepositoryInterface
{
    public function findById(int $id): ?BlogCategory;
    public function findByIds(array $ids): array;
    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogCategory;
    public function all(string $tenantId = 'default'): array;
    public function save(BlogCategory $category): int;
    public function update(BlogCategory $category): bool;
    public function delete(int $id): bool;
    public function getTree(string $tenantId = 'default'): array;
    public function reassignPosts(int $fromCategoryId, int $toCategoryId): void;
}
