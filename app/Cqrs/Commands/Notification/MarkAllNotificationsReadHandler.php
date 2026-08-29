<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Repositories\NotificationRepositoryInterface;

class MarkAllNotificationsReadHandler implements CommandHandlerInterface
{
    private NotificationRepositoryInterface $notifications;

    public function __construct(?NotificationRepositoryInterface $notifications = null)
    {
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
    }

    public function handle(object $command): int
    {
        assert($command instanceof MarkAllNotificationsReadCommand);

        return $this->notifications->markAllAsReadForUser($command->userId);
    }
}
