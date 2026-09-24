<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\Ports\UserProgressPort;

final class UserProgressPortService implements UserProgressPort
{
    public function __construct(
        private readonly MediaEntryRepositoryInterface $entryRepository,
        private readonly ?MediaItemRepositoryInterface $itemRepository = null
    ) {
    }

    public function getUserProgress(int $userId, int $mediaId, string $tenantId = 'default'): ?array
    {
        $entry = $this->entryRepository->findByUserAndMedia($userId, $mediaId);
        if ($entry === null) {
            return null;
        }

        return [
            'id' => $entry->getId(),
            'user_id' => $entry->getUserId(),
            'media_id' => $entry->getMediaItemId(),
            'status' => $entry->getStatus()->value,
            'progress' => $entry->getProgressEpisodes(),
            'progress_chapters' => $entry->getProgressChapters(),
            'progress_volumes' => $entry->getProgressVolumes(),
            'score' => $entry->getScore(),
            'notes' => $entry->getNotes(),
            'is_favorite' => false,
            'updated_at' => $entry->getUpdatedAt(),
        ];
    }

    public function updateUserProgress(
        int $userId,
        int $mediaId,
        int $progress = 0,
        float|int|null $progressChapters = 0.0,
        int|string|null $progressVolumes = 0,
        ?float $score = null,
        ?string $status = null,
        ?string $notes = null,
        string $tenantId = 'default'
    ): bool {
        $actualProgress = $progress;
        $actualChapters = 0.0;
        $actualVolumes = 0;
        $actualScore = $score;
        $actualStatus = $status;
        $actualNotes = $notes;

        if (is_string($progressVolumes)) {
            $actualStatus = $progressVolumes;
            $actualScore = $progressChapters !== null ? (float)$progressChapters : null;
            $actualChapters = 0.0;
            $actualVolumes = 0;
        } else {
            $actualChapters = (float)($progressChapters ?? 0.0);
            $actualVolumes = (int)($progressVolumes ?? 0);
        }

        $entry = $this->entryRepository->findByUserAndMedia($userId, $mediaId);
        $now = date('Y-m-d H:i:s');

        if ($entry === null) {
            $entryStatus = $actualStatus !== null ? (MediaLibraryStatus::tryFrom($actualStatus) ?? MediaLibraryStatus::WATCHING) : MediaLibraryStatus::WATCHING;
            $entry = new MediaEntry(
                id: null,
                tenantId: $tenantId,
                userId: $userId,
                mediaItemId: $mediaId,
                status: $entryStatus,
                score: $actualScore,
                progressEpisodes: $actualProgress,
                progressChapters: $actualChapters,
                progressVolumes: $actualVolumes,
                startDate: null,
                finishDate: null,
                notes: $actualNotes,
                isPrivate: false,
                rewatchCount: 0,
                createdAt: $now,
                updatedAt: $now
            );
            $this->entryRepository->save($entry);
            return true;
        }

        if ($actualProgress > 0 || $entry->getProgressEpisodes() === 0) {
            $entry->setProgressEpisodes($actualProgress);
        }
        if ($actualChapters > 0.0 || $entry->getProgressChapters() === 0.0) {
            $entry->setProgressChapters($actualChapters);
        }
        if ($actualVolumes > 0 || $entry->getProgressVolumes() === 0) {
            $entry->setProgressVolumes($actualVolumes);
        }
        if ($actualScore !== null) {
            $entry->setScore($actualScore);
        }
        if ($actualStatus !== null) {
            $parsedStatus = MediaLibraryStatus::tryFrom($actualStatus);
            if ($parsedStatus !== null) {
                $entry->setStatus($parsedStatus);
            }
        }
        if ($actualNotes !== null) {
            $entry->setNotes($actualNotes);
        }

        $entry->setUpdatedAt($now);
        $this->entryRepository->update($entry);
        return true;
    }

    public function isUserAtOrBeyondEpisode(int $userId, int $mediaId, float $episodeNumber, string $tenantId = 'default'): bool
    {
        $entry = $this->entryRepository->findByUserAndMedia($userId, $mediaId);
        if ($entry === null) {
            return false;
        }

        $userProgress = (float)$entry->getProgressEpisodes();
        if ($userProgress >= $episodeNumber) {
            return true;
        }

        if ($entry->getStatus() === MediaLibraryStatus::COMPLETED) {
            if ($this->itemRepository !== null) {
                $item = $this->itemRepository->findById($mediaId);
                if ($item !== null) {
                    if ($item->getStatus() === MediaStatus::RELEASING) {
                        return $userProgress >= $episodeNumber;
                    }
                    $totalEpisodes = (float)($item->getEpisodes() ?? 0);
                    if ($totalEpisodes > 0 && $episodeNumber > $totalEpisodes) {
                        return false;
                    }
                }
            }
            return true;
        }

        return false;
    }

    public function isUserAtOrBeyondChapter(int $userId, int $mediaId, float $chapterNumber, string $tenantId = 'default'): bool
    {
        $entry = $this->entryRepository->findByUserAndMedia($userId, $mediaId);
        if ($entry === null) {
            return false;
        }

        $userProgress = (float)$entry->getProgressChapters();
        if ($userProgress >= $chapterNumber) {
            return true;
        }

        if ($entry->getStatus() === MediaLibraryStatus::COMPLETED) {
            if ($this->itemRepository !== null) {
                $item = $this->itemRepository->findById($mediaId);
                if ($item !== null) {
                    if ($item->getStatus() === MediaStatus::RELEASING) {
                        return $userProgress >= $chapterNumber;
                    }
                    $totalChapters = (float)($item->getChapters() ?? 0);
                    if ($totalChapters > 0 && $chapterNumber > $totalChapters) {
                        return false;
                    }
                }
            }
            return true;
        }

        return false;
    }

    public function getWatchedEpisodesCount(int $userId, string $tenantId = 'default'): int
    {
        $stats = $this->entryRepository->getUserStatistics($userId, $tenantId);
        return (int)($stats['anime']['episodes_watched'] ?? 0);
    }

    public function getReadChaptersCount(int $userId, string $tenantId = 'default'): int
    {
        $stats = $this->entryRepository->getUserStatistics($userId, $tenantId);
        return (int)($stats['manga']['chapters_read'] ?? 0);
    }
}
