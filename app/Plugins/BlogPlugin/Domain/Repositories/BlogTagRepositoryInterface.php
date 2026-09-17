<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;

interface BlogTagRepositoryInterface
{
    public function findById(int $id): ?BlogTag;
    public function findByIds(array $ids): array;
    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogTag;
    public function findByName(string $name, string $tenantId = 'default'): ?BlogTag;
    public function all(string $tenantId = 'default'): array;
    public function save(BlogTag $tag): int;
    public function update(BlogTag $tag): bool;
    public function delete(int $id): bool;
    public function findOrCreateMultiple(array $tagNames, string $tenantId = 'default'): array;
}
