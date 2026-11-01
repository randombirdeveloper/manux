<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

use App\Domain\Entities\AuditLog;
use App\Domain\Repositories\RepositoryInterface;

interface AuditLogRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?AuditLog;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findByUser(int $userId, int $limit = 50, int $offset = 0): array;

    public function findByEntity(string $entityType, string $entityId): array;

    public function countAll(): int;

    public function save(object $entity): void;
}
