<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Messaging\Application\Port\NotificationQueryPortInterface;
use PDO;

class DatabaseNotificationQueryPort implements NotificationQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getNotifications(int $userId, int $limit = 20, int $offset = 0): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));
        $safeOffset = max(0, $offset);

        $stmt = $pdo->prepare('SELECT id, user_id, type, data, is_read, created_at FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $safeOffset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUnreadCount(int $userId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $stmt->execute([':user_id' => $userId]);

        return (int)$stmt->fetchColumn();
    }

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        $pdo = $this->connection->getPdo();
        $offset = max(0, ($page - 1) * $perPage);

        $where = 'user_id = :user_id';
        $params = [':user_id' => $userId];
        if ($filter === 'unread') {
            $where .= ' AND is_read = 0';
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE {$where}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $unreadStmt->execute([':user_id' => $userId]);
        $unreadCount = (int)$unreadStmt->fetchColumn();

        $sql = "SELECT id, user_id, type, data, is_read, created_at FROM notifications WHERE {$where} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'items' => $items,
            'total' => $total,
            'unread_count' => $unreadCount,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }
}
