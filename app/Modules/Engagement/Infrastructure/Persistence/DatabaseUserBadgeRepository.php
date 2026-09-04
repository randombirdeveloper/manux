<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\UserBadge;
use App\Domain\Repositories\UserBadgeRepositoryInterface as LegacyUserBadgeRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\UserBadgeRepositoryInterface;

class DatabaseUserBadgeRepository implements UserBadgeRepositoryInterface, LegacyUserBadgeRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findByUser(int $userId): array
    {
        return $this->entityStore->findBy(UserBadge::class, ['user_id' => $userId]);
    }

    public function hasBadge(int $userId, int $badgeId): bool
    {
        return $this->entityStore->exists(UserBadge::class, ['user_id' => $userId, 'badge_id' => $badgeId]);
    }

    public function awardBadge(int $userId, int $badgeId): UserBadge
    {
        $ub = new UserBadge();
        $ub->user_id = $userId;
        $ub->badge_id = $badgeId;
        $ub->awarded_at = date('Y-m-d H:i:s');

        if (!$this->hasBadge($userId, $badgeId)) {
            $this->entityStore->save($ub);
        }

        return $ub;
    }

    public function revokeBadge(int $userId, int $badgeId): void
    {
        $this->entityStore->deleteWhere(UserBadge::class, ['user_id' => $userId, 'badge_id' => $badgeId]);
    }
}
