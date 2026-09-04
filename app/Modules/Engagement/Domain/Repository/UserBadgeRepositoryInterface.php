<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\UserBadge;

interface UserBadgeRepositoryInterface
{
    public function findByUser(int $userId): array;

    public function hasBadge(int $userId, int $badgeId): bool;

    public function awardBadge(int $userId, int $badgeId): UserBadge;

    public function revokeBadge(int $userId, int $badgeId): void;
}
