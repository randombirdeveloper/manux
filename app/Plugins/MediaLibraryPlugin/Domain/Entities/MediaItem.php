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
        return !empty($this->titleEnglish) ? $this->titleEnglish : $this->titleRomaji;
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

    public function getReleaseYear(): ?int
    {
        if (($this->seasonYear ?? 0) > 0) {
            return $this->seasonYear;
        }
        $metaYear = (int)($this->extraMeta['release_year'] ?? 0);
        if ($metaYear > 0) {
            return $metaYear;
        }
        $startDate = $this->extraMeta['start_date'] ?? null;
        $parsed = is_string($startDate) && strlen($startDate) >= 4 ? (int)substr($startDate, 0, 4) : 0;
        return $parsed > 1900 ? $parsed : null;
    }

    public function getCountryOfOrigin(): string
    {
        $code = strtoupper(trim((string)($this->extraMeta['country_of_origin'] ?? '')));
        return $code !== '' ? $code : match ($this->format) {
            MediaFormat::MANHWA, MediaFormat::WEBTOON => 'KR',
            MediaFormat::MANHUA => 'CN',
            default => 'JP',
        };
    }

    public function getCountryLabel(): string
    {
        $code = strtolower($this->getCountryOfOrigin());
        $key = 'media.origin.' . $code;
        $translated = __($key);
        return $translated !== $key ? $translated : strtoupper($code);
    }

    public function getMalScore(): ?float
    {
        $raw = isset($this->extraMeta['mal_score']) && is_numeric($this->extraMeta['mal_score'])
            ? (float)$this->extraMeta['mal_score']
            : (($this->averageScore ?? 0) > 0 ? (float)$this->averageScore : 0.0);
        return $raw > 0.0 ? ($raw > 10.0 ? round($raw / 10.0, 2) : round($raw, 2)) : null;
    }

    public function getImdbScore(): ?float
    {
        $val = isset($this->extraMeta['imdb_score']) && is_numeric($this->extraMeta['imdb_score']) ? (float)$this->extraMeta['imdb_score'] : 0.0;
        return $val > 0.0 ? round($val, 1) : null;
    }

    public function getGenres(): array
    {
        $genres = $this->extraMeta['genres'] ?? [];
        if (!is_array($genres)) {
            return [];
        }
        $out = [];
        foreach ($genres as $g) {
            $raw = trim((string)$g);
            if ($raw === '') {
                continue;
            }
            $key = 'media.genres.' . strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $raw));
            $translated = function_exists('__') ? (string)__($key) : $raw;
            $out[] = ($translated !== '' && $translated !== $key) ? $translated : $raw;
        }
        return $out;
    }

    public function getStudios(): array
    {
        $studios = $this->extraMeta['studios'] ?? [];
        return is_array($studios) ? array_values(array_filter(array_map('strval', $studios))) : [];
    }

    public function getMalUrl(): ?string
    {
        foreach (['mal_url', 'jikan_url'] as $key) {
            if (!empty($this->extraMeta[$key]) && is_string($this->extraMeta[$key])) {
                return $this->extraMeta[$key];
            }
        }
        return ($this->malId ?? 0) > 0 ? 'https://myanimelist.net/' . $this->type->value . '/' . $this->malId : null;
    }

    public function getImdbUrl(): ?string
    {
        if (!empty($this->extraMeta['imdb_url']) && is_string($this->extraMeta['imdb_url'])) {
            return $this->extraMeta['imdb_url'];
        }
        return !empty($this->extraMeta['imdb_id']) && is_string($this->extraMeta['imdb_id'])
            ? 'https://www.imdb.com/title/' . $this->extraMeta['imdb_id'] . '/' : null;
    }

    public function getKitsuUrl(): ?string
    {
        if (!empty($this->extraMeta['kitsu_url']) && is_string($this->extraMeta['kitsu_url'])) {
            return $this->extraMeta['kitsu_url'];
        }
        $slugOrId = (!empty($this->extraMeta['kitsu_slug']) && is_string($this->extraMeta['kitsu_slug']))
            ? $this->extraMeta['kitsu_slug'] : (string)($this->kitsuId ?? '');
        return $slugOrId !== '' ? 'https://kitsu.app/' . $this->type->value . '/' . $slugOrId : null;
    }

    public function getAnilistUrl(): ?string
    {
        if (!empty($this->extraMeta['anilist_url']) && is_string($this->extraMeta['anilist_url'])) {
            return $this->extraMeta['anilist_url'];
        }
        return ($this->anilistId ?? 0) > 0 ? 'https://anilist.co/' . $this->type->value . '/' . $this->anilistId : null;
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
