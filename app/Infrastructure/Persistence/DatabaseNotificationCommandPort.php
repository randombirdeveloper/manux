<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Notifications\NotificationCommandPortInterface;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationCommandPort as CanonicalDatabaseNotificationCommandPort;

class DatabaseNotificationCommandPort extends CanonicalDatabaseNotificationCommandPort implements NotificationCommandPortInterface
{
}
