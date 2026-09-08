<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Repositories\RepositoryInterface;

interface PostRepositoryInterface extends RepositoryInterface
{
    public function findByThread(int $threadId, int $limit = 50, int $offset = 0): array;

    public function findByUser(int $userId, int $limit = 20): array;

    public function count(array $criteria = []): int;

    public function getReplyCountsForThreads(array $threadIds): array;

    public function getLastPostsForThreads(array $threadIds): array;
}
