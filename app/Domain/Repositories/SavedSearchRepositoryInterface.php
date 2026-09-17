<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\SavedSearch;

interface SavedSearchRepositoryInterface
{
    public function listUserSearches(int $userId, string $tenantId = 'default'): array;

    public function findSearch(int $id, int $userId, string $tenantId = 'default'): ?SavedSearch;

    public function createSearch(SavedSearch $search): void;

    public function updateSearch(SavedSearch $search): void;

    public function deleteSearch(int $id, int $userId, string $tenantId = 'default'): bool;

    public function listActiveSearches(string $tenantId = 'default'): array;

    public function recordMatches(array $matches): int;

    public function listMatches(int $savedSearchId, string $tenantId = 'default', int $limit = 50): array;

    public function updateLastScannedId(int $savedSearchId, int $lastId): void;
}
