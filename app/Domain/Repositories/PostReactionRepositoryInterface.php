<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface PostReactionRepositoryInterface
{
    public function addIfAbsent(int $tenantId, int $postId, int $userId, string $type): bool;

    public function remove(int $tenantId, int $postId, int $userId, string $type): bool;

    public function summariesForPosts(int $tenantId, array $postIds, ?int $currentUserId = null): array;

    public function reactors(int $tenantId, int $postId, string $type, int $limit = 50): array;
}
