<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;

class MediaItem
{
    public function __construct(
        private ?int $id,
        private string $tenantId,
        private MediaType $type,
        private MediaFormat $format,
        private MediaStatus $status,
        private ?MediaSeason $season,
        private ?int $seasonYear,
        private string $titleRomaji,
        private ?string $titleEnglish,
        private ?string $titleNative,
        private ?string $synopsis,
        private ?string $coverImage,
        private ?string $bannerImage,
        private ?int $episodes,
        private ?float $chapters,
        private ?int $volumes,
        private ?int $duration,
        private ?float $averageScore,
        private int $popularity,
        private bool $isAdult,
        private ?int $malId,
        private ?string $kitsuId,
        private ?string $mangadexId,
        private ?string $mangaupdatesId,
        private ?int $anilistId,
        private ?array $extraMeta,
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

    public function getType(): MediaType
    {
        return $this->type;
    }

    public function getFormat(): MediaFormat
    {
        return $this->format;
    }

    public function getStatus(): MediaStatus
    {
        return $this->status;
    }

    public function getSeason(): ?MediaSeason
    {
        return $this->season;
    }

    public function getSeasonYear(): ?int
    {
        return $this->seasonYear;
    }

    public function getTitleRomaji(): string
    {
        return $this->titleRomaji;
    }

    public function getTitleEnglish(): ?string
    {
        return $this->titleEnglish;
    }

    public function getTitleNative(): ?string
    {
        return $this->titleNative;
    }

    public function getPreferredTitle(): string
    {
        if (!empty($this->titleEnglish)) {
            return $this->titleEnglish;
        }

        return $this->titleRomaji;
    }

    public function getSynopsis(): ?string
    {
        return $this->synopsis;
    }

    public function getCoverImage(): ?string
    {
        return $this->coverImage;
    }

    public function getBannerImage(): ?string
    {
        return $this->bannerImage;
    }

    public function getEpisodes(): ?int
    {
        return $this->episodes;
    }

    public function getChapters(): ?float
    {
        return $this->chapters;
    }

    public function getVolumes(): ?int
    {
        return $this->volumes;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function getAverageScore(): ?float
    {
        return $this->averageScore;
    }

    public function getPopularity(): int
    {
        return $this->popularity;
    }

    public function isAdult(): bool
    {
        return $this->isAdult;
    }

    public function getMalId(): ?int
    {
        return $this->malId;
    }

    public function getKitsuId(): ?string
    {
        return $this->kitsuId;
    }

    public function getMangadexId(): ?string
    {
        return $this->mangadexId;
    }

    public function getMangaupdatesId(): ?string
    {
        return $this->mangaupdatesId;
    }

    public function getAnilistId(): ?int
    {
        return $this->anilistId;
    }

    public function getExtraMeta(): ?array
    {
        return $this->extraMeta;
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
}
