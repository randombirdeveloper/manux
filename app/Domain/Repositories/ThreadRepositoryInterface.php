<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Thread;

interface ThreadRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Thread;
    public function findByCategory(int $categoryId, int $limit = 20, int $offset = 0): array;
    public function findLatest(int $limit = 10): array;
    public function incrementViews(int $threadId): void;
}

