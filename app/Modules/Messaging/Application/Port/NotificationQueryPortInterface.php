<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Application\Port;

interface NotificationQueryPortInterface
{
    public function getNotifications(int $userId, int $limit = 20, int $offset = 0): array;

    public function getUnreadCount(int $userId): int;

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array;
}
