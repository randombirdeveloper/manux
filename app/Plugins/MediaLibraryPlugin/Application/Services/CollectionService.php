<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use InvalidArgumentException;

class CollectionService
{
    public function __construct(
        private MediaCustomListRepositoryInterface $listRepo,
        private MediaItemRepositoryInterface $itemRepo,
        private ?MediaListProjectionRebuilder $rebuilder = null
    ) {
    }

    public function create(
        int $userId,
        string $title,
        string $slug,
        ?string $description,
        MediaVisibility $visibility,
        bool $isRanked = false,
        string $tenantId = 'default'
    ): MediaCustomList {
        if (trim($title) === '') {
            throw new InvalidArgumentException(__('media.validation.title_required'));
        }

        $now = date('Y-m-d H:i:s');
        $list = new MediaCustomList(
            null,
            $tenantId,
            $userId,
            $title,
            $slug,
            $description,
            $visibility,
            $isRanked,
            0,
            $now,
            $now
        );

        $id = $this->listRepo->save($list);
        $list->setId($id);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForCustomList($id, $list->getTenantId());
        }

        return $list;
    }

    public function update(int $userId, int $listId, array $data): MediaCustomList
    {
        $list = $this->listRepo->findById($listId);
        if ($list === null || $list->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        if (isset($data['title'])) {
            $title = trim((string)$data['title']);
            if ($title === '') {
                throw new InvalidArgumentException(__('media.validation.title_required'));
            }
            $list->setTitle($title);
        }

        if (isset($data['slug'])) {
            $list->setSlug((string)$data['slug']);
        }

        if (array_key_exists('description', $data)) {
            $list->setDescription($data['description'] !== null ? (string)$data['description'] : null);
        }

        if (isset($data['visibility'])) {
            $visibility = $data['visibility'] instanceof MediaVisibility
                ? $data['visibility']
                : MediaVisibility::from((string)$data['visibility']);
            $list->setVisibility($visibility);
        }

        if (isset($data['is_ranked'])) {
            $list->setIsRanked((bool)$data['is_ranked']);
        }

        if (array_key_exists('cover_image_path', $data)) {
            $list->setCoverImagePath($data['cover_image_path'] !== null ? (string)$data['cover_image_path'] : null);
        }

        if (array_key_exists('cover_entry_id', $data)) {
            $list->setCoverEntryId($data['cover_entry_id'] !== null ? (int)$data['cover_entry_id'] : null);
        }

        $list->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->listRepo->update($list);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForCustomList($listId, $list->getTenantId());
        }

        return $list;
    }

    public function delete(int $userId, int $listId): void
    {
        $list = $this->listRepo->findById($listId);
        if ($list === null || $list->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        $tenantId = $list->getTenantId();
        $this->listRepo->delete($listId);

        if ($this->rebuilder !== null) {
            $this->rebuilder->deleteForList('collection', $listId, $tenantId);
        }
    }

    public function addItem(int $userId, int $listId, int $mediaItemId, ?string $notes = null): MediaCustomListItem
    {
        $list = $this->listRepo->findById($listId);
        if ($list === null || $list->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        $item = $this->itemRepo->findById($mediaItemId);
        if ($item === null) {
            throw new InvalidArgumentException(__('media.errors.item_not_found'));
        }

        $existingItems = $this->listRepo->getListItems($listId);
        foreach ($existingItems as $existing) {
            if ($existing->getMediaItemId() === $mediaItemId) {
                throw new InvalidArgumentException(__('media.validation.already_in_list'));
            }
        }

        $position = count($existingItems);
        $now = date('Y-m-d H:i:s');
        $listItem = new MediaCustomListItem(
            null,
            $listId,
            $mediaItemId,
            $position,
            $notes,
            $now
        );

        $id = $this->listRepo->addItem($listItem);
        $listItem->setId($id);
        $listItem->setMediaItem($item);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForCustomList($listId, $list->getTenantId());
        }

        return $listItem;
    }

    public function removeItem(int $userId, int $listId, int $mediaItemId): void
    {
        $list = $this->listRepo->findById($listId);
        if ($list === null || $list->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        $this->listRepo->removeItem($listId, $mediaItemId);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForCustomList($listId, $list->getTenantId());
        }
    }

    public function reorderItems(int $userId, int $listId, array $orderedMediaItemIds): void
    {
        $list = $this->listRepo->findById($listId);
        if ($list === null || $list->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        $this->listRepo->reorderItems($listId, $orderedMediaItemIds);

        if ($this->rebuilder !== null) {
            $this->rebuilder->rebuildForCustomList($listId, $list->getTenantId());
        }
    }

    public function duplicate(int $userId, int $listId): MediaCustomList
    {
        $source = $this->listRepo->findById($listId);
        if ($source === null) {
            throw new InvalidArgumentException(__('media.errors.list_not_found'));
        }

        $title = $source->getTitle() . ' (' . __('media.common.copy') . ')';
        $slug = $source->getSlug() . '-copy-' . time();
        $newList = $this->create(
            $userId,
            $title,
            $slug,
            $source->getDescription(),
            MediaVisibility::PRIVATE,
            $source->isRanked(),
            $source->getTenantId()
        );

        $items = $this->listRepo->getListItems($listId);
        foreach ($items as $item) {
            $this->addItem($userId, (int)$newList->getId(), $item->getMediaItemId(), $item->getNotes());
        }

        return $this->listRepo->findById((int)$newList->getId()) ?? $newList;
    }
}
