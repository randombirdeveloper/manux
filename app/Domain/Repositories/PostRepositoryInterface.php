<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Post;

interface PostRepositoryInterface extends RepositoryInterface
{
    public function findByThread(int $threadId, int $limit = 50, int $offset = 0): array;
    public function findByUser(int $userId, int $limit = 20): array;
}

