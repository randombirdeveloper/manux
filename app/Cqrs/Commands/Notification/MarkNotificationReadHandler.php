<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Notification;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\NotificationEntity;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;

class MarkNotificationReadHandler implements CommandHandlerInterface
{
    private NotificationRepositoryInterface $notifications;

    public function __construct(?NotificationRepositoryInterface $notifications = null)
    {
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof MarkNotificationReadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . MarkNotificationReadCommand::class);
        }

        $notification = $this->notifications->find($command->notificationId);
        if (!$notification instanceof NotificationEntity) {
            throw new NotFoundException(__('errors.not_found'));
        }

        if ($notification->user_id !== $command->userId) {
            throw new ForbiddenException(__('errors.forbidden'));
        }

        $this->notifications->markAsRead($command->notificationId);

        return true;
    }
}
