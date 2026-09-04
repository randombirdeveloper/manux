<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface as CanonicalAuditLogRepositoryInterface;

interface AuditLogRepositoryInterface extends CanonicalAuditLogRepositoryInterface, RepositoryInterface
{
    public function findByUser(int $userId, int $limit = 50, int $offset = 0): array;

    public function findByEntity(string $entityType, string $entityId): array;

    public function countAll(): int;
}
