<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\NotificationEntity;
use App\Modules\Messaging\Application\Port\NotificationQueryPortInterface;

class DatabaseNotificationQueryPort implements NotificationQueryPortInterface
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

    public function getNotifications(int $userId, int $limit = 20, int $offset = 0): array
    {
        $safeLimit = max(1, min($limit, 100));
        $safeOffset = max(0, $offset);

        $entities = $this->em->findBy(
            NotificationEntity::class,
            ['user_id' => $userId],
            ['created_at' => 'DESC'],
            $safeLimit,
            $safeOffset
        );

        return array_map(fn (NotificationEntity $n): array => $this->formatNotificationRow($n), $entities);
    }

    public function getUnreadCount(int $userId): int
    {
        return $this->em->count(NotificationEntity::class, [
            'user_id' => $userId,
            'is_read' => 0,
        ]);
    }

    public function getUserNotifications(int $userId, string $filter = 'all', int $page = 1, int $perPage = 20): array
    {
        $offset = max(0, ($page - 1) * $perPage);

        $criteria = ['user_id' => $userId];
        if ($filter === 'unread') {
            $criteria['is_read'] = 0;
        }

        $total = $this->em->count(NotificationEntity::class, $criteria);
        $unreadCount = $this->em->count(NotificationEntity::class, [
            'user_id' => $userId,
            'is_read' => 0,
        ]);

        $entities = $this->em->findBy(
            NotificationEntity::class,
            $criteria,
            ['created_at' => 'DESC'],
            $perPage,
            $offset
        );

        $items = array_map(fn (NotificationEntity $n): array => $this->formatNotificationRow($n), $entities);

        return [
            'items' => $items,
            'total' => $total,
            'unread_count' => $unreadCount,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    private function formatNotificationRow(NotificationEntity $n): array
    {
        $decoded = is_string($n->data) ? (json_decode($n->data, true) ?: []) : (is_array($n->data) ? $n->data : []);
        $rawText = isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : '';
        if (empty($decoded['user']) && empty($decoded['username']) && empty($decoded['actor_name']) && $rawText !== '' && preg_match('/^([^\s]+)\s+kullanıcısı(?:ndan)?/u', $rawText, $m)) {
            $decoded['user'] = $m[1];
        }
        if (empty($decoded['thread']) && empty($decoded['thread_title']) && $rawText !== '' && preg_match('/kullanıcısı\s+(.+?)\s+konusuna/u', $rawText, $m)) {
            $decoded['thread_title'] = $m[1];
        }
        return [
            'id' => $n->id,
            'user_id' => $n->user_id,
            'type' => $n->type,
            'data' => !empty($decoded) ? (string)json_encode($decoded, JSON_UNESCAPED_UNICODE) : $n->data,
            'is_read' => $n->is_read,
            'created_at' => $n->created_at,
        ];
    }
}
