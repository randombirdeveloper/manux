<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListCardDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\PaginatedMediaLists;

interface MediaListDiscoveryRepositoryInterface
{
    public function paginate(
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): PaginatedMediaLists;

    public function getUserLists(
        int $ownerUserId,
        MediaListDiscoveryFilters $filters,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): PaginatedMediaLists;

    public function findCard(
        string $kind,
        int $id,
        int $viewerUserId,
        ?int $viewerRoleId,
        string $tenantId = 'default'
    ): ?MediaListCardDTO;
}
