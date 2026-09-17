<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\UserBan;

interface UserBanRepositoryInterface extends RepositoryInterface
{
    public function findActiveSiteBan(int $userId): ?UserBan;

    public function findActiveCategoryBan(int $userId, int $categoryId): ?UserBan;

    public function findActiveBansByUser(int $userId): array;

    public function findAllActive(int $limit = 50, int $offset = 0): array;

    public function countActive(): int;
}
