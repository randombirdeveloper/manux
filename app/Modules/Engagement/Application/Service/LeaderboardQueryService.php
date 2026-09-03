<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Database\Connection;
use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseLeaderboardQueryPort;

class LeaderboardQueryService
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
