<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Repositories\NotificationRepositoryInterface;

class EntityManagerNotificationRepository implements NotificationRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {}

    public function find(int $id): ?NotificationEntity
    {
        $result = $this->em->find(NotificationEntity::class, $id);
        return ($result instanceof NotificationEntity) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(NotificationEntity::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(NotificationEntity::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?NotificationEntity
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findUnreadByUser(int $userId, int $limit = 50): array
    {
        $all = $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit);
        return array_values(array_filter($all, static fn(NotificationEntity $n): bool => $n->read_at === null));
    }

    public function markAsRead(int $notificationId): void
    {
        $notification = $this->find($notificationId);
        if ($notification !== null) {
            $notification->read_at = date('Y-m-d H:i:s');
            $this->save($notification);
        }
    }

    public function markAllAsReadForUser(int $userId): int
    {
        $unread = $this->findUnreadByUser($userId, 1000);
        $now = date('Y-m-d H:i:s');
        foreach ($unread as $notification) {
            $notification->read_at = $now;
            $this->save($notification);
        }
        return count($unread);
    }

    public function countUnreadByUser(int $userId): int
    {
        return count($this->findUnreadByUser($userId, 1000));
    }
}
