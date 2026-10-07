<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use InvalidArgumentException;

class LibraryService
{
    public function __construct(
        private MediaEntryRepositoryInterface $entryRepo,
        private MediaItemRepositoryInterface $itemRepo
    ) {
    }

    public function addToLibrary(int $userId, int $mediaItemId, MediaLibraryStatus $status, string $tenantId = 'default'): MediaEntry
    {
        $item = $this->itemRepo->findById($mediaItemId);
        if ($item === null) {
            throw new InvalidArgumentException(__('media.errors.item_not_found'));
        }

        $existing = $this->entryRepo->findByUserAndMedia($userId, $mediaItemId, $tenantId);
        if ($existing !== null) {
            $existing->setStatus($status);
            $existing->setUpdatedAt(date('Y-m-d H:i:s'));
            $this->entryRepo->update($existing);
            $existing->setMediaItem($item);
            return $existing;
        }

        $now = date('Y-m-d H:i:s');
        $entry = new MediaEntry(
            null,
            $tenantId,
            $userId,
            $mediaItemId,
            $status,
            null,
            0,
            0.00,
            0,
            null,
            null,
            null,
            false,
            0,
            $now,
            $now
        );

        $id = $this->entryRepo->save($entry);
        $entry->setId($id);
        $entry->setMediaItem($item);

        return $entry;
    }

    public function updateProgress(int $userId, int $entryId, array $data): MediaEntry
    {
        $entry = $this->entryRepo->findById($entryId);
        if ($entry === null || $entry->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.entry_not_found'));
        }

        $item = $entry->getMediaItem() ?? $this->itemRepo->findById($entry->getMediaItemId());

        if (isset($data['episodes'])) {
            $episodes = (int)$data['episodes'];
            if ($episodes < 0) {
                throw new InvalidArgumentException(__('media.validation.negative_progress'));
            }
            if ($item !== null && $item->getEpisodes() !== null && $item->getEpisodes() > 0 && $episodes > $item->getEpisodes()) {
                throw new InvalidArgumentException(__('media.validation.exceeds_total_episodes'));
            }
            $entry->setProgressEpisodes($episodes);
        }

        if (isset($data['chapters'])) {
            $chapters = (float)$data['chapters'];
            if ($chapters < 0) {
                throw new InvalidArgumentException(__('media.validation.negative_progress'));
            }
            if ($item !== null && $item->getChapters() !== null && $item->getChapters() > 0 && $chapters > $item->getChapters()) {
                throw new InvalidArgumentException(__('media.validation.exceeds_total_chapters'));
            }
            $entry->setProgressChapters($chapters);
        }

        if (isset($data['volumes'])) {
            $volumes = (int)$data['volumes'];
            if ($volumes < 0) {
                throw new InvalidArgumentException(__('media.validation.negative_progress'));
            }
            if ($item !== null && $item->getVolumes() !== null && $item->getVolumes() > 0 && $volumes > $item->getVolumes()) {
                throw new InvalidArgumentException(__('media.validation.exceeds_total_volumes'));
            }
            $entry->setProgressVolumes($volumes);
        }

        if (isset($data['score'])) {
            $score = $data['score'] !== null ? (float)$data['score'] : null;
            if ($score !== null && ($score < 0.0 || $score > 10.0)) {
                throw new InvalidArgumentException(__('media.validation.invalid_score'));
            }
            $entry->setScore($score);
        }

        if (isset($data['status'])) {
            $status = $data['status'] instanceof MediaLibraryStatus ? $data['status'] : MediaLibraryStatus::from((string)$data['status']);
            $entry->setStatus($status);
            if ($status === MediaLibraryStatus::COMPLETED && $item !== null) {
                if ($item->getEpisodes() !== null && $entry->getProgressEpisodes() === 0) {
                    $entry->setProgressEpisodes($item->getEpisodes());
                }
                if ($item->getChapters() !== null && $entry->getProgressChapters() === 0.0) {
                    $entry->setProgressChapters($item->getChapters());
                }
                if ($item->getVolumes() !== null && $entry->getProgressVolumes() === 0) {
                    $entry->setProgressVolumes($item->getVolumes());
                }
                if ($entry->getFinishDate() === null) {
                    $entry->setFinishDate(date('Y-m-d'));
                }
            }
        }

        if (isset($data['start_date'])) {
            $entry->setStartDate($data['start_date'] !== null ? (string)$data['start_date'] : null);
        }

        if (isset($data['finish_date'])) {
            $entry->setFinishDate($data['finish_date'] !== null ? (string)$data['finish_date'] : null);
        }

        if (isset($data['notes'])) {
            $entry->setNotes($data['notes'] !== null ? (string)$data['notes'] : null);
        }

        if (isset($data['is_private'])) {
            $entry->setIsPrivate((bool)$data['is_private']);
        }

        if (isset($data['rewatch_count'])) {
            $entry->setRewatchCount((int)$data['rewatch_count']);
        }

        $entry->setUpdatedAt(date('Y-m-d H:i:s'));
        $this->entryRepo->update($entry);

        return $entry;
    }

    public function updateStatus(int $userId, int $entryId, MediaLibraryStatus $status): MediaEntry
    {
        return $this->updateProgress($userId, $entryId, ['status' => $status]);
    }

    public function removeFromLibrary(int $userId, int $entryId): void
    {
        $entry = $this->entryRepo->findById($entryId);
        if ($entry === null || $entry->getUserId() !== $userId) {
            throw new InvalidArgumentException(__('media.errors.entry_not_found'));
        }

        $this->entryRepo->delete($entryId);
    }

    public function getUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): array
    {
        return $this->entryRepo->getUserLibrary($userId, $tenantId, $filters);
    }

    public function countUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): int
    {
        return $this->entryRepo->countUserLibrary($userId, $tenantId, $filters);
    }

    public function getUserStatistics(int $userId, string $tenantId = 'default'): array
    {
        return $this->entryRepo->getUserStatistics($userId, $tenantId);
    }
}
