<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Repositories;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;

interface MediaCustomListRepositoryInterface
{
    public function findById(int $id): ?MediaCustomList;
    public function findBySlug(string $slug, ?int $userId = null, string $tenantId = 'default'): ?MediaCustomList;
    public function save(MediaCustomList $list): int;
    public function update(MediaCustomList $list): bool;
    public function delete(int $id): bool;
    public function getUserLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array;
    public function addItem(MediaCustomListItem $item): int;
    public function removeItem(int $listId, int $mediaItemId): bool;
    public function reorderItems(int $listId, array $orderedMediaItemIds): bool;
    public function getListItems(int $listId): array;
}
