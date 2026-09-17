<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\CategoryModerator;

interface CategoryModeratorRepositoryInterface extends RepositoryInterface
{
    public function findByUser(int $userId): array;

    public function findByCategory(int $categoryId): array;

    public function findByUserAndCategory(int $userId, int $categoryId): ?CategoryModerator;

    public function deleteById(int $id): bool;
}
