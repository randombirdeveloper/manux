<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Feed\FeedQueryPortInterface;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseFeedQueryPort as CanonicalDatabaseFeedQueryPort;

class DatabaseFeedQueryPort extends CanonicalDatabaseFeedQueryPort implements FeedQueryPortInterface
{
}
