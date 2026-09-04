<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

interface PostReactionRepositoryInterface
{
    public function addIfAbsent(int $tenantId, int $postId, int $userId, string $reactionType): bool;

    public function removeIfExists(int $tenantId, int $postId, int $userId, string $reactionType): bool;

    public function remove(int $tenantId, int $postId, int $userId, string $reactionType): bool;

    public function summariesForPosts(int $tenantId, array $postIds, ?int $currentUserId = null): array;

    public function userReactionsForPost(int $tenantId, int $postId, int $userId): array;

    public function reactors(int $tenantId, int $postId, ?string $type = null, int $limit = 50, ?string $lastCreatedAt = null, ?int $lastId = null): array;
}
