<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

class MarkAllNotificationsReadCommand
{
    public function __construct(
        public int $userId
    ) {}
}
