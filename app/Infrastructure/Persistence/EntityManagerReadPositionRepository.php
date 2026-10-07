<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ReadPosition;
use App\Domain\Repositories\ReadPositionRepositoryInterface;

class EntityManagerReadPositionRepository implements ReadPositionRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?object
    {
        return $this->em->find(ReadPosition::class, $id);
    }

    public function findAll(): array
    {
        return $this->em->findAll(ReadPosition::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ReadPosition::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?ReadPosition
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

    public function getReadPosition(int $userId, int $threadId, string $tenantId = 'default'): ?int
    {
        $pos = $this->findOneBy([
            'user_id' => $userId,
            'thread_id' => $threadId,
            'tenant_id' => $tenantId,
        ]);

        return $pos !== null ? (int)$pos->last_read_post_id : null;
    }

    public function setReadPosition(int $userId, int $threadId, int $postId, string $tenantId = 'default'): void
    {
        if ($userId <= 0 || $threadId <= 0 || $postId <= 0) {
            return;
        }

        $current = $this->getReadPosition($userId, $threadId, $tenantId);
        if ($current !== null && $postId <= $current) {
            return;
        }

        $this->em->tableUpsert(
            'read_positions',
            [
                'user_id' => $userId,
                'thread_id' => $threadId,
                'tenant_id' => $tenantId,
                'last_read_post_id' => $postId,
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            ['user_id', 'thread_id', 'tenant_id']
        );
    }
}
