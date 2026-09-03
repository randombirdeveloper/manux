<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Notifications\NotificationCommandPortInterface;
use App\Database\Connection;
use PDO;

final class DatabaseNotificationCommandPort implements NotificationCommandPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function markAllRead(int $userId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->rowCount();
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            ':id' => $notificationId,
            ':user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }
}
