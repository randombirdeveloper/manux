<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

use App\Shared\Application\Bus\CommandInterface;

class MarkNotificationReadCommand implements CommandInterface
{
    public function __construct(
        public int $notificationId,
        public int $userId
    ) {
    }
}
