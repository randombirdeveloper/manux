<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;

interface MediaTierTemplateRepositoryInterface
{
    public function findById(int $id): ?MediaTierTemplate;
    public function findBySlug(string $slug, ?string $tenantId = 'default'): ?MediaTierTemplate;
    public function save(MediaTierTemplate $template): int;
    public function update(MediaTierTemplate $template): bool;
    public function delete(int $id): bool;
    public function getCatalog(?string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array;
    public function countCatalog(?string $tenantId = 'default', array $filters = []): int;
    public function getPendingApproval(int $page = 1, int $perPage = 20): array;
    public function countPendingApproval(): int;
}
