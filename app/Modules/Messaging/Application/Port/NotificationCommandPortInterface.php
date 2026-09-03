<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Port;

interface NotificationCommandPortInterface
{
    public function markAllRead(int $userId): int;

    public function markRead(int $userId, int $notificationId): bool;
}
