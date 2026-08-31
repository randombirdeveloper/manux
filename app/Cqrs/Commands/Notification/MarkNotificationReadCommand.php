<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

class MarkNotificationReadCommand
{
    public function __construct(
        public int $notificationId,
        public int $userId
    ) {}
}
