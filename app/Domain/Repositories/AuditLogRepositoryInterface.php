<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface AuditLogRepositoryInterface extends RepositoryInterface
{
    public function findByUser(int $userId, int $limit = 50, int $offset = 0): array;

    public function findByEntity(string $entityType, string $entityId): array;

    public function countAll(): int;
}
