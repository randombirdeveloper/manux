<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Notifications\NotificationQueryPortInterface;
use App\Database\Connection;
use PDO;

final class DatabaseNotificationQueryPort implements NotificationQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        $pdo = $this->connection->getPdo();
        $offset = max(0, ($page - 1) * $perPage);
        $limit = max(1, min($perPage, 100));

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0');
        $countStmt->execute([':user_id' => $userId]);
        $unreadCount = (int)$countStmt->fetchColumn();

        $whereClause = 'WHERE user_id = :user_id';
        if ($filter === 'unread') {
            $whereClause .= ' AND is_read = 0';
        } elseif ($filter === 'read') {
            $whereClause .= ' AND is_read = 1';
        }

        $totalStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications {$whereClause}");
        $totalStmt->execute([':user_id' => $userId]);
        $total = (int)$totalStmt->fetchColumn();

        $sql = "SELECT id, user_id, type, data, is_read, group_key, created_at FROM notifications {$whereClause} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $payload = json_decode((string)($row['data'] ?? '{}'), true);
            $items[] = [
                'id' => (int)$row['id'],
                'type' => (string)$row['type'],
                'data' => is_array($payload) ? $payload : [],
                'is_read' => (bool)$row['is_read'],
                'group_key' => $row['group_key'] !== null ? (string)$row['group_key'] : null,
                'created_at' => (string)$row['created_at'],
            ];
        }

        return [
            'items' => $items,
            'total' => $total,
            'unread_count' => $unreadCount,
            'page' => $page,
            'per_page' => $limit,
        ];
    }
}
