<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface NotificationRepositoryInterface extends RepositoryInterface
{
    public function findUnreadByUser(int $userId, int $limit = 50): array;

    public function markAsRead(int $notificationId): void;

    public function markAllAsReadForUser(int $userId): int;

    public function countUnreadByUser(int $userId): int;
}
