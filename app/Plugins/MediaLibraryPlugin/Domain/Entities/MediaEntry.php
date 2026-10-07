<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;

class MediaEntry
{
    private ?MediaItem $mediaItem = null;

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $userId,
        private int $mediaItemId,
        private MediaLibraryStatus $status,
        private ?float $score,
        private int $progressEpisodes,
        private float $progressChapters,
        private int $progressVolumes,
        private ?string $startDate,
        private ?string $finishDate,
        private ?string $notes,
        private bool $isPrivate,
        private int $rewatchCount,
        private string $createdAt,
        private string $updatedAt
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getMediaItemId(): int
    {
        return $this->mediaItemId;
    }

    public function getStatus(): MediaLibraryStatus
    {
        return $this->status;
    }

    public function setStatus(MediaLibraryStatus $status): void
    {
        $this->status = $status;
    }

    public function getScore(): ?float
    {
        return $this->score;
    }

    public function setScore(?float $score): void
    {
        $this->score = $score;
    }

    public function getProgressEpisodes(): int
    {
        return $this->progressEpisodes;
    }

    public function setProgressEpisodes(int $progressEpisodes): void
    {
        $this->progressEpisodes = $progressEpisodes;
    }

    public function getProgressChapters(): float
    {
        return $this->progressChapters;
    }

    public function setProgressChapters(float $progressChapters): void
    {
        $this->progressChapters = $progressChapters;
    }

    public function getProgressVolumes(): int
    {
        return $this->progressVolumes;
    }

    public function setProgressVolumes(int $progressVolumes): void
    {
        $this->progressVolumes = $progressVolumes;
    }

    public function getStartDate(): ?string
    {
        return $this->startDate;
    }

    public function setStartDate(?string $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getFinishDate(): ?string
    {
        return $this->finishDate;
    }

    public function setFinishDate(?string $finishDate): void
    {
        $this->finishDate = $finishDate;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function isPrivate(): bool
    {
        return $this->isPrivate;
    }

    public function setIsPrivate(bool $isPrivate): void
    {
        $this->isPrivate = $isPrivate;
    }

    public function getRewatchCount(): int
    {
        return $this->rewatchCount;
    }

    public function setRewatchCount(int $rewatchCount): void
    {
        $this->rewatchCount = $rewatchCount;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function getMediaItem(): ?MediaItem
    {
        return $this->mediaItem;
    }

    public function setMediaItem(?MediaItem $mediaItem): void
    {
        $this->mediaItem = $mediaItem;
    }
}
