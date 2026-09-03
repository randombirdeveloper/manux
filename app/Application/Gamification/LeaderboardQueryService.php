<?php

declare(strict_types=1);

namespace App\Application\Gamification;

use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseLeaderboardQueryPort;

final class LeaderboardQueryService
{
    private LeaderboardQueryPortInterface $port;

    public function __construct(LeaderboardQueryPortInterface|Connection $portOrConnection)
    {
        $this->port = ($portOrConnection instanceof Connection)
            ? new DatabaseLeaderboardQueryPort($portOrConnection)
            : $portOrConnection;
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50): array
    {
        return $this->port->getLeaderboard($period, $limit);
    }
}
