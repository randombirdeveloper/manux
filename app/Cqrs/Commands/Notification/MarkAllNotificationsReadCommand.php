<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

use App\Shared\Application\Bus\CommandInterface;

class MarkAllNotificationsReadCommand implements CommandInterface
{
    public function __construct(
        public int $userId
    ) {
    }
}
