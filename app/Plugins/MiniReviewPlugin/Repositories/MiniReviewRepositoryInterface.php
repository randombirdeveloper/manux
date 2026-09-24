<?php

declare(strict_types=1);

namespace App\Plugins\MiniReviewPlugin\Repositories;

interface MiniReviewRepositoryInterface
{
    public function findById(int $id, string $tenantId = 'default'): ?array;

    public function createReview(array $data): int;

    public function updateReview(int $id, array $data, string $tenantId = 'default'): bool;

    public function deleteReview(int $id, string $tenantId = 'default'): bool;
}
