<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\NotificationEntity;
use App\Modules\Messaging\Application\Port\NotificationCommandPortInterface;

class DatabaseNotificationCommandPort implements NotificationCommandPortInterface
{
    private EntityStoreInterface $em;

    public function __construct(?Connection $connection = null, ?EntityStoreInterface $em = null)
    {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
    }

    public function markAllRead(int $userId): int
    {
        return $this->em->updateWhere(
            NotificationEntity::class,
            ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')],
            ['user_id' => $userId, 'is_read' => 0]
        );
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        $updated = $this->em->updateWhere(
            NotificationEntity::class,
            ['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')],
            ['id' => $notificationId, 'user_id' => $userId]
        );
        return $updated > 0;
    }
}
