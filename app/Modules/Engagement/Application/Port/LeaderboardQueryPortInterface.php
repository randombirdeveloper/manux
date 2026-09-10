<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Port;

interface LeaderboardQueryPortInterface
{
    public function getLeaderboard(string $period = 'all_time', int $limit = 50, string $sort = 'reputation'): array;
}
