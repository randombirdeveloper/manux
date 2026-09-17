<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;

interface BlogCommentRepositoryInterface
{
    public function findById(int $id): ?BlogComment;
    public function getTreeByPostId(int $postId, string $tenantId = 'default', bool $onlyApproved = true): array;
    public function save(BlogComment $comment): int;
    public function update(BlogComment $comment): bool;
    public function delete(int $id): bool;
    public function countByPostId(int $postId, bool $onlyApproved = true): int;
    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array;
}
