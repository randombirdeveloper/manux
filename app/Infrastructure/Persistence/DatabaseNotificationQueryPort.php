<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Notifications\NotificationQueryPortInterface;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationQueryPort as CanonicalDatabaseNotificationQueryPort;

class DatabaseNotificationQueryPort extends CanonicalDatabaseNotificationQueryPort implements NotificationQueryPortInterface
{
}
