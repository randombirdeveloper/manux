<?php

declare(strict_types=1);

namespace App\Gamification;

use App\Database\EntityManager;
use App\Domain\Entities\Badge;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBadge;

class BadgeEngine
{
    public function __construct(
        private ?EntityManager $em = null
    ) {
        $this->em = $em ?? new EntityManager();
    }

    public function checkAndAwardBadges(User $user, int $userReputation): array
    {
        $awarded = [];
        $badges = $this->em->findAll(Badge::class);

        foreach ($badges as $badge) {
            if ($userReputation >= $badge->min_reputation) {
                $existing = $this->em->findOneBy(UserBadge::class, [
                    'user_id' => $user->id,
                    'badge_id' => $badge->id,
                ]);

                if (!$existing) {
                    $userBadge = new UserBadge();
                    $userBadge->user_id = $user->id;
                    $userBadge->badge_id = $badge->id;
                    $userBadge->awarded_at = date('Y-m-d H:i:s');
                    $this->em->save($userBadge);
                    $awarded[] = $badge;
                }
            }
        }

        return $awarded;
    }
}

