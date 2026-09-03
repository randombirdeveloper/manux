<?php

declare(strict_types=1);

namespace App\Application\Notifications;

use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseNotificationQueryPort;

final class NotificationQueryService
{
    private NotificationQueryPortInterface $port;

    public function __construct(NotificationQueryPortInterface|Connection $portOrConnection)
    {
        $this->port = ($portOrConnection instanceof Connection)
            ? new DatabaseNotificationQueryPort($portOrConnection)
            : $portOrConnection;
    }

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        return $this->port->getUserNotifications($userId, $filter, $page, $perPage);
    }
}
