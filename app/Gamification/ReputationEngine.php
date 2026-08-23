<?php

declare(strict_types=1);

namespace App\Gamification;

use App\Domain\Entities\User;
use App\Domain\ValueObjects\ReputationPoints;

final class ReputationEngine
{
    public const EVENT_THREAD_CREATED = 'thread_created';
    public const EVENT_POST_CREATED = 'post_created';
    public const EVENT_SOLUTION_MARKED = 'solution_marked';
    public const EVENT_UPVOTED = 'upvoted';
    public const EVENT_DOWNVOTED = 'downvoted';

    /** @var array<string, int> */
    private array $pointRules = [
        self::EVENT_THREAD_CREATED => 5,
        self::EVENT_POST_CREATED => 2,
        self::EVENT_SOLUTION_MARKED => 15,
        self::EVENT_UPVOTED => 10,
        self::EVENT_DOWNVOTED => -5,
    ];

    public function awardPoints(User $user, string $event): int
    {
        $pointsChange = $this->pointRules[$event] ?? 0;
        $currentRep = new ReputationPoints($user->reputation ?? 0);

        if ($pointsChange >= 0) {
            $newRep = $currentRep->add($pointsChange);
        } else {
            $newRep = $currentRep->subtract(abs($pointsChange));
        }

        $user->reputation = $newRep->getValue();
        return $user->reputation;
    }

    public function calculateRank(int $reputation): string
    {
        return match (true) {
            $reputation >= 1000 => 'Grand Master',
            $reputation >= 500 => 'Master',
            $reputation >= 200 => 'Senior Contributor',
            $reputation >= 50 => 'Active Member',
            default => 'Newcomer',
        };
    }
}
