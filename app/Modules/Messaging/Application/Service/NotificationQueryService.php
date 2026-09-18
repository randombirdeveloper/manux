<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Modules\Messaging\Application\Port\NotificationQueryPortInterface;

class NotificationQueryService
{
    private NotificationQueryPortInterface $port;

    public function __construct(?NotificationQueryPortInterface $port = null)
    {
        $resolved = $port ?? (function_exists('app') && app()->has(NotificationQueryPortInterface::class) ? app(NotificationQueryPortInterface::class) : null);
        if ($resolved === null) {
            $resolved = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationQueryPort();
        }
        $this->port = $resolved;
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
