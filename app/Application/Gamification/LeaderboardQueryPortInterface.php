<?php

declare(strict_types=1);

namespace App\Application\Gamification;

interface LeaderboardQueryPortInterface
{
    public function getLeaderboard(string $period = 'all_time', int $limit = 50): array;
}
