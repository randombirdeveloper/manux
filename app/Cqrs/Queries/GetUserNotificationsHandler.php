<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;

class GetUserNotificationsHandler implements QueryHandlerInterface
{
    private NotificationRepositoryInterface $notifications;

    public function __construct(?NotificationRepositoryInterface $notifications = null)
    {
        $this->notifications = $notifications ?? app(NotificationRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetUserNotificationsQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetUserNotificationsQuery::class);
        }

        return $this->notifications->findUnreadByUser($query->userId, $query->limit);
    }
}
