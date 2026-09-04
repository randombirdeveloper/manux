<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\Thread;
use App\Domain\Repositories\RepositoryInterface;

interface ThreadRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Thread;

    public function findByCategory(int $categoryId, int $limit = 20, int $offset = 0): array;

    public function findLatest(int $limit = 10): array;

    public function findByUser(int $userId, int $limit = 20): array;

    public function incrementViews(int $threadId): void;

    public function count(array $criteria = []): int;
}
