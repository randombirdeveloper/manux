<?php

declare(strict_types=1);

namespace App\Modules\Messaging\Domain\Repository;

use App\Domain\Repositories\RepositoryInterface;

interface NotificationRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?object;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findUnreadByUser(int $userId, int $limit = 50): array;

    public function countUnreadByUser(int $userId): int;

    public function markAsRead(int $id): void;

    public function markAllAsReadForUser(int $userId): int;

    public function save(object $notification): void;

    public function delete(object $notification): void;
}
