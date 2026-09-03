<?php

declare(strict_types=1);

namespace App\Application\Notifications;

interface NotificationQueryPortInterface
{
    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array;
}
