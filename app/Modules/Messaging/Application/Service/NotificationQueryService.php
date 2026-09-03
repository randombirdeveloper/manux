<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Database\Connection;
use App\Modules\Messaging\Application\Port\NotificationQueryPortInterface;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationQueryPort;

class NotificationQueryService
{
    private NotificationQueryPortInterface $port;

    public function __construct(NotificationQueryPortInterface|Connection $portOrConnection)
    {
        $this->port = ($portOrConnection instanceof Connection)
            ? new DatabaseNotificationQueryPort($portOrConnection)
            : $portOrConnection;
    }

    public function getNotifications(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->port->getNotifications($userId, $limit, $offset);
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->port->getUnreadCount($userId);
    }

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        return $this->port->getUserNotifications($userId, $filter, $page, $perPage);
    }
}
