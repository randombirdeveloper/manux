<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface QueueRepositoryInterface
{
    public function countPending(string $queue = 'default'): int;

    public function countFailed(): int;

    public function recentFailed(int $limit = 50, int $offset = 0): array;

    public function deleteFailed(int $id): bool;

    public function purgeQueue(string $queue = 'default'): int;
}
