<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;

class EntityManagerAuditLogRepository implements AuditLogRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?AuditLog
    {
        $result = $this->em->find(AuditLog::class, $id);
        return ($result instanceof AuditLog) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(AuditLog::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(AuditLog::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?AuditLog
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
        $this->em->save($entity);
    }

    public function findByUser(int $userId, int $limit = 50, int $offset = 0): array
    {
        return $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit, $offset);
    }

    public function findByEntity(string $entityType, string $entityId): array
    {
        return $this->findBy(['entity_type' => $entityType, 'entity_id' => $entityId], ['created_at' => 'DESC']);
    }

    public function countAll(): int
    {
        return count($this->findAll());
    }
}
