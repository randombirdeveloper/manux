<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\UserFriendship;

interface UserFriendshipRepositoryInterface extends RepositoryInterface
{
    public function sendRequest(int $requesterId, int $addresseeId): UserFriendship;

    public function acceptRequest(int $requestId, int $userId): ?UserFriendship;

    public function rejectRequest(int $requestId, int $userId): ?UserFriendship;

    public function removeFriend(int $userId1, int $userId2): bool;

    public function areFriends(int $userId1, int $userId2): bool;

    public function getFriendshipStatus(int $userId1, int $userId2): ?int;

    public function getPendingRequests(int $userId): array;

    public function getFriends(int $userId, int $limit = 50, int $offset = 0): array;

    public function getFriendCount(int $userId): int;

    public function findRequest(int $requesterId, int $addresseeId): ?UserFriendship;
}
