<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

interface MediaListProjectionRepositoryInterface
{
    public function getCustomListRow(int $listId, string $tenantId = 'default'): ?array;

    public function getCustomListItems(int $listId): array;

    public function updateCustomListCoverAndCount(int $listId, ?int $coverEntryId, int $entriesCount): void;

    public function getTierListRow(int $tierListId, string $tenantId = 'default'): ?array;

    public function getMediaItemsByIds(array $ids): array;

    public function updateTierListCover(int $tierListId, ?int $coverEntryId): void;

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int;

    public function upsertDiscoveryRecord(array $params): void;

    public function deleteDiscoveryRecord(string $kind, int $listId, string $tenantId = 'default'): void;

    public function deleteLikesForList(string $kind, int $listId, string $tenantId = 'default'): void;

    public function getAllCustomLists(?string $tenantId = null): array;

    public function getAllTierLists(?string $tenantId = null): array;
}
