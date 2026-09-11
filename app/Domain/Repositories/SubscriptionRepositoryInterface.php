<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface SubscriptionRepositoryInterface extends RepositoryInterface
{
    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array;

    public function existsForUser(int $userId, int $threadId): bool;

    public function subscribersOfThread(int $threadId): array;

    public function count(array $criteria = []): int;

    public function findWithThreadsByUser(int $userId, int $limit = 20, int $offset = 0): array;
}
