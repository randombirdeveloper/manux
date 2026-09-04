<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface as CanonicalNotificationRepositoryInterface;

interface NotificationRepositoryInterface extends CanonicalNotificationRepositoryInterface, RepositoryInterface
{
    public function findUnreadByUser(int $userId, int $limit = 50): array;

    public function markAllAsReadForUser(int $userId): int;

    public function countUnreadByUser(int $userId): int;
}
