<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;

class LeaderboardQueryService
{
    private LeaderboardQueryPortInterface $port;

    public function __construct(?LeaderboardQueryPortInterface $port = null)
    {
        $this->port = $port ?? (function_exists('app') && app()->has(LeaderboardQueryPortInterface::class) ? app(LeaderboardQueryPortInterface::class) : null);
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50, string $sort = 'reputation'): array
    {
        return $this->port->getLeaderboard($period, $limit, $sort);
    }
}
