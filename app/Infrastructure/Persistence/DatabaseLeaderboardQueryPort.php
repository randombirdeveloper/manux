<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Gamification\LeaderboardQueryPortInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseLeaderboardQueryPort as CanonicalDatabaseLeaderboardQueryPort;

class DatabaseLeaderboardQueryPort extends CanonicalDatabaseLeaderboardQueryPort implements LeaderboardQueryPortInterface
{
}
