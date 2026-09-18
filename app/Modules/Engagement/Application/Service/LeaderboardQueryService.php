<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;

class LeaderboardQueryService
{
    private LeaderboardQueryPortInterface $port;

    public function __construct(?LeaderboardQueryPortInterface $port = null)
    {
        $resolved = $port ?? (function_exists('app') && app()->has(LeaderboardQueryPortInterface::class) ? app(LeaderboardQueryPortInterface::class) : null);
        if ($resolved === null && function_exists('app') && app()->has(\App\Database\Connection::class)) {
            $resolved = new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseLeaderboardQueryPort(app(\App\Database\Connection::class));
        }
        $this->port = $resolved ?? new \App\Modules\Engagement\Infrastructure\Persistence\DatabaseLeaderboardQueryPort(new \App\Database\Connection());
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50, string $sort = 'reputation'): array
    {
        return $this->port->getLeaderboard($period, $limit, $sort);
    }
}
