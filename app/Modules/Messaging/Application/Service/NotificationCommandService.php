<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Service;

use App\Modules\Messaging\Application\Port\NotificationCommandPortInterface;

class NotificationCommandService
{
    private NotificationCommandPortInterface $port;

    public function __construct(?NotificationCommandPortInterface $port = null)
    {
        $resolved = $port ?? (function_exists('app') && app()->has(NotificationCommandPortInterface::class) ? app(NotificationCommandPortInterface::class) : null);
        if ($resolved === null) {
            $resolved = new \App\Modules\Messaging\Infrastructure\Persistence\DatabaseNotificationCommandPort();
        }
        $this->port = $resolved;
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
