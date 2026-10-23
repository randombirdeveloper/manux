<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\DTOs;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListKind;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListProfile;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use JsonSerializable;

final class MediaListCardDTO implements JsonSerializable
{
    public function __construct(
        private readonly MediaListKind $kind,
        private readonly int $id,
        private readonly string $title,
        private readonly string $slug,
        private readonly ?string $description,
        private readonly MediaVisibility $visibility,
        private readonly ?string $coverImagePath,
        private readonly ?int $coverEntryId,
        private readonly int $entriesCount,
        private readonly int $animeCount,
        private readonly int $mangaCount,
        private readonly MediaListProfile $mediaProfile,
        private readonly int $likeCount,
        private readonly bool $isLikedByViewer,
        private readonly array $owner,
        private readonly string $detailUrl,
        private readonly string $createdAt,
        private readonly string $updatedAt,
        private readonly array $previewPosters = [],
        private readonly bool $hasCustomBanner = false
    ) {
    }

    public function getKind(): MediaListKind
    {
        return $this->kind;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getVisibility(): MediaVisibility
    {
        return $this->visibility;
    }

    public function getCoverImagePath(): ?string
    {
        return $this->coverImagePath;
    }

    public function getCoverEntryId(): ?int
    {
        return $this->coverEntryId;
    }

    public function getEntriesCount(): int
    {
        return $this->entriesCount;
    }

    public function getAnimeCount(): int
    {
        return $this->animeCount;
    }

    public function getMangaCount(): int
    {
        return $this->mangaCount;
    }

    public function getMediaProfile(): MediaListProfile
    {
        return $this->mediaProfile;
    }

    public function getLikeCount(): int
    {
        return $this->likeCount;
    }

    public function isLikedByViewer(): bool
    {
        return $this->isLikedByViewer;
    }

    public function getOwner(): array
    {
        return $this->owner;
    }

    public function getDetailUrl(): string
    {
        return $this->detailUrl;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function getPreviewPosters(): array
    {
        return $this->previewPosters;
    }

    public function hasCustomBanner(): bool
    {
        return $this->hasCustomBanner;
    }

    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'visibility' => $this->visibility->value,
            'cover_image_path' => $this->coverImagePath,
            'cover_entry_id' => $this->coverEntryId,
            'entries_count' => $this->entriesCount,
            'anime_count' => $this->animeCount,
            'manga_count' => $this->mangaCount,
            'media_profile' => $this->mediaProfile->value,
            'like_count' => $this->likeCount,
            'is_liked_by_viewer' => $this->isLikedByViewer,
            'owner' => $this->owner,
            'detail_url' => $this->detailUrl,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'preview_posters' => $this->previewPosters,
            'has_custom_banner' => $this->hasCustomBanner,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
