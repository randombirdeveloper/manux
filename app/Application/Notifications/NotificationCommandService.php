<?php

declare(strict_types=1);

namespace App\Application\Notifications;

use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseNotificationCommandPort;

final class NotificationCommandService
{
    private NotificationCommandPortInterface $port;

    public function __construct(NotificationCommandPortInterface|Connection $portOrConnection)
    {
        $this->port = ($portOrConnection instanceof Connection)
            ? new DatabaseNotificationCommandPort($portOrConnection)
            : $portOrConnection;
    }

    public function markAllRead(int $userId): int
    {
        return $this->port->markAllRead($userId);
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        return $this->port->markRead($userId, $notificationId);
    }
}
