<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadRating;
use App\Modules\Forum\Domain\Repository\ThreadRatingRepositoryInterface;

use App\Tenancy\Contracts\TenantAwareRepositoryInterface;
use App\Tenancy\TenantAwareRepositoryTrait;

class EntityManagerThreadRatingRepository implements ThreadRatingRepositoryInterface, TenantAwareRepositoryInterface
{
    use TenantAwareRepositoryTrait;

    private ?EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function find(int $id): ?ThreadRating
    {
        $result = $this->em?->find(ThreadRating::class, $id);
        return ($result instanceof ThreadRating) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->findBy([]);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(ThreadRating::class, $this->applyTenantScope($criteria), $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?ThreadRating
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        if ($entity instanceof ThreadRating && empty($entity->tenant_id)) {
            $entity->tenant_id = $this->getTenantId();
        }
        $this->em?->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em?->delete($entity);
    }

    public function findUserRating(int $threadId, int $userId, string $tenantId = 'default'): ?ThreadRating
    {
        return $this->findOneBy([
            'thread_id' => $threadId,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
        ]);
    }

    public function findByThread(int $threadId, string $tenantId = 'default'): array
    {
        return $this->findBy([
            'thread_id' => $threadId,
            'tenant_id' => $tenantId,
        ], ['created_at' => 'DESC']);
    }
}
