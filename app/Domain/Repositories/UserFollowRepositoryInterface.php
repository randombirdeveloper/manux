<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\UserFollow;

interface UserFollowRepositoryInterface extends RepositoryInterface
{
    public function follow(int $followerId, int $followingId): bool;

    public function unfollow(int $followerId, int $followingId): bool;

    public function isFollowing(int $followerId, int $followingId): bool;

    public function getFollowers(int $userId, int $limit = 50, int $offset = 0): array;

    public function getFollowing(int $userId, int $limit = 50, int $offset = 0): array;

    public function getFollowerCount(int $userId): int;

    public function getFollowingCount(int $userId): int;

    public function getFollowerIds(int $userId): array;
}
