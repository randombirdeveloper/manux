<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;

interface BlogPostRepositoryInterface
{
    public function findById(int $id, bool $withTrashed = false): ?BlogPost;
    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogPost;
    public function save(BlogPost $post): int;
    public function update(BlogPost $post): bool;
    public function delete(int $id): bool;
    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 10, array $filters = []): array;
    public function count(string $tenantId = 'default', array $filters = []): int;
    public function getPopular(string $tenantId = 'default', int $limit = 5, int $days = 30): array;
    public function incrementViewCount(int $postId): void;
}
