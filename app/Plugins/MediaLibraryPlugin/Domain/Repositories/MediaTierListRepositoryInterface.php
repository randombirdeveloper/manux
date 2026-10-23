<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;

interface MediaTierListRepositoryInterface
{
    public function findById(int $id): ?MediaTierList;
    public function findBySlug(string $slug, ?int $userId = null, string $tenantId = 'default'): ?MediaTierList;
    public function save(MediaTierList $tierList): int;
    public function update(MediaTierList $tierList): bool;
    public function delete(int $id): bool;
    public function getUserTierLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array;
    public function getPublicTierLists(string $tenantId = 'default', int $page = 1, int $perPage = 20): array;
    public function countPublicTierLists(string $tenantId = 'default'): int;
}
