<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

class MediaCustomListItem
{
    private ?MediaItem $mediaItem = null;

    public function __construct(
        private ?int $id,
        private int $listId,
        private int $mediaItemId,
        private int $position,
        private ?string $notes,
        private string $createdAt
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

    public function getListId(): int
    {
        return $this->listId;
    }

    public function getMediaItemId(): int
    {
        return $this->mediaItemId;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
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
