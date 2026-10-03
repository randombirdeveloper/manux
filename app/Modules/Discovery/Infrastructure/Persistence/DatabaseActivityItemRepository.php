<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ActivityItem;
use App\Modules\Discovery\Domain\Repository\ActivityItemRepositoryInterface;

class DatabaseActivityItemRepository implements ActivityItemRepositoryInterface
{
    private ?EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function find(int $id): ?ActivityItem
    {
        $result = $this->em?->find(ActivityItem::class, $id);
        return ($result instanceof ActivityItem) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(ActivityItem::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(ActivityItem::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?ActivityItem
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em?->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em?->delete($entity);
    }

    public function getFeed(int $limit = 20, int $offset = 0, ?string $tenantId = null): array
    {
        $criteria = ['visibility' => 'everyone'];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }

        return $this->findBy($criteria, ['created_at' => 'DESC'], $limit, $offset);
    }

    public function getUserActivities(int $userId, int $limit = 20, int $offset = 0, ?string $tenantId = null): array
    {
        $criteria = ['user_id' => $userId];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }

        return $this->findBy($criteria, ['created_at' => 'DESC'], $limit, $offset);
    }
}
