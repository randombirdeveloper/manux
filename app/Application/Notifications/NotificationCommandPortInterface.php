<?php

declare(strict_types=1);

namespace App\Application\Notifications;

interface NotificationCommandPortInterface
{
    public function markAllRead(int $userId): int;

    public function markRead(int $userId, int $notificationId): bool;
}
