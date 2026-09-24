<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Repositories;

interface LoreEntryRepositoryInterface
{
    public function findEntryById(int $id, string $tenantId = 'default'): ?array;

    public function createEntry(array $data): int;

    public function updateEntry(int $id, array $data, string $tenantId = 'default'): bool;

    public function createRevision(array $data): int;

    public function findRevisionById(int $id, string $tenantId = 'default'): ?array;

    public function getRevisions(int $entryId, string $tenantId = 'default'): array;

    public function updateRevisionStatus(int $revisionId, string $status, ?int $moderatorUserId = null, string $tenantId = 'default'): bool;
}
