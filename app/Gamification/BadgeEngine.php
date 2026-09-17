<?php

declare(strict_types=1);

namespace App\Gamification;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBadge;

class BadgeEngine
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function checkAndAwardBadges(User $user, int $userReputation): array
    {
        if ($user->id === null) {
            return [];
        }

        $awarded = [];
        $badges = $this->em->findAll(Badge::class);

        foreach ($badges as $badge) {
            if (!$badge instanceof Badge) {
                continue;
            }

            if ($userReputation >= $badge->min_reputation) {
                $existing = $this->em->findOneBy(UserBadge::class, [
                    'user_id' => $user->id,
                    'badge_id' => $badge->id,
                ]);

                if (!$existing instanceof UserBadge) {
                    $userBadge = new UserBadge();
                    $userBadge->user_id = (int)$user->id;
                    $userBadge->badge_id = (int)$badge->id;
                    $userBadge->awarded_at = date('Y-m-d H:i:s');
                    $this->em->save($userBadge);
                    $awarded[] = $badge;
                }
            }
        }

        return $awarded;
    }

    public function progress(int $userId, int $userReputation): array
    {
        $badges = $this->em->findAll(Badge::class);
        $progress = [];

        foreach ($badges as $badge) {
            if (!$badge instanceof Badge) {
                continue;
            }

            $minRep = max(1, (int)$badge->min_reputation);
            $current = min($minRep, max(0, $userReputation));
            $pct = min(100.0, max(0.0, round(($current / $minRep) * 100, 1)));

            $progress[] = [
                'badge_id' => $badge->id,
                'name' => $badge->name,
                'current' => $current,
                'target' => $minRep,
                'percentage' => $pct,
                'is_unlocked' => $userReputation >= $minRep,
            ];
        }

        return $progress;
    }
}

