<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;

class MediaCustomList
{
    private array $items = [];

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $userId,
        private string $title,
        private string $slug,
        private ?string $description,
        private MediaVisibility $visibility,
        private bool $isRanked,
        private int $entriesCount,
        private string $createdAt,
        private string $updatedAt,
        private ?string $coverImagePath = null,
        private ?int $coverEntryId = null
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

    public function getTitle(): string
    {
        return localized_value($this->title);
    }

    public function getRawTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getDescription(): ?string
    {
        return $this->description !== null ? localized_value($this->description) : null;
    }

    public function getRawDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getVisibility(): MediaVisibility
    {
        return $this->visibility;
    }

    public function setVisibility(MediaVisibility $visibility): void
    {
        $this->visibility = $visibility;
    }

    public function isRanked(): bool
    {
        return $this->isRanked;
    }

    public function setIsRanked(bool $isRanked): void
    {
        $this->isRanked = $isRanked;
    }

    public function getEntriesCount(): int
    {
        return $this->entriesCount;
    }

    public function setEntriesCount(int $entriesCount): void
    {
        $this->entriesCount = $entriesCount;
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

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): void
    {
        $this->items = $items;
    }

    public function getCoverImagePath(): ?string
    {
        return $this->coverImagePath;
    }

    public function setCoverImagePath(?string $coverImagePath): void
    {
        $this->coverImagePath = $coverImagePath;
    }

    public function getCoverEntryId(): ?int
    {
        return $this->coverEntryId;
    }

    public function setCoverEntryId(?int $coverEntryId): void
    {
        $this->coverEntryId = $coverEntryId;
    }
}
