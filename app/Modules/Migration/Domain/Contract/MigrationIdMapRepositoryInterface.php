<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

interface MigrationIdMapRepositoryInterface
{
    public function findTargetId(string $runUuid, string $entityType, string $sourceId): ?string;

    public function findSourceId(string $runUuid, string $entityType, string $targetId): ?string;

    public function recordMapping(string $runUuid, int $tenantId, string $entityType, string $sourceId, string $targetId, array $metadata = []): void;

    public function recordBatch(string $runUuid, int $tenantId, string $entityType, array $mappings): void;

    public function listMappings(string $runUuid, string $entityType, int $limit = 100, int $offset = 0): array;

    public function countByEntityType(string $runUuid, string $entityType): int;

    public function deleteByRun(string $runUuid): void;
}
