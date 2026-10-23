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

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getTenantId(): string { return $this->tenantId; }
    public function getType(): MediaType { return $this->type; }
    public function getFormat(): MediaFormat { return $this->format; }
    public function getStatus(): MediaStatus { return $this->status; }
    public function getSeason(): ?MediaSeason { return $this->season; }
    public function getSeasonYear(): ?int { return $this->seasonYear; }
    public function getTitleRomaji(): string { return $this->titleRomaji; }
    public function getTitleEnglish(): ?string { return $this->titleEnglish; }
    public function getTitleNative(): ?string { return $this->titleNative; }
    public function getPreferredTitle(): string { return !empty($this->titleEnglish) ? $this->titleEnglish : $this->titleRomaji; }
    public function getSynopsis(): ?string { return $this->synopsis; }
    public function getCoverImage(): ?string { return $this->coverImage; }
    public function getBannerImage(): ?string { return $this->bannerImage; }
    public function getEpisodes(): ?int { return $this->episodes; }
    public function getChapters(): ?float { return $this->chapters; }
    public function getVolumes(): ?int { return $this->volumes; }
    public function getDuration(): ?int { return $this->duration; }
    public function getAverageScore(): ?float { return $this->averageScore; }
    public function getPopularity(): int { return $this->popularity; }
    public function isAdult(): bool { return $this->isAdult; }
    public function getMalId(): ?int { return $this->malId; }
    public function getKitsuId(): ?string { return $this->kitsuId; }
    public function getMangadexId(): ?string { return $this->mangadexId; }
    public function getMangaupdatesId(): ?string { return $this->mangaupdatesId; }
    public function getAnilistId(): ?int { return $this->anilistId; }
    public function getExtraMeta(): ?array { return $this->extraMeta; }

    public function getReleaseYear(): ?int
    {
        if ($this->seasonYear !== null && $this->seasonYear > 0) {
            return $this->seasonYear;
        }
        $metaYear = $this->extraMeta['release_year'] ?? null;
        if ($metaYear !== null && (int)$metaYear > 0) {
            return (int)$metaYear;
        }
        $startDate = $this->extraMeta['start_date'] ?? null;
        if (is_string($startDate) && strlen($startDate) >= 4) {
            $parsed = (int)substr($startDate, 0, 4);
            if ($parsed > 1900) {
                return $parsed;
            }
        }
        return null;
    }

    public function getCountryOfOrigin(): string
    {
        $code = strtoupper(trim((string)($this->extraMeta['country_of_origin'] ?? '')));
        if ($code !== '') {
            return $code;
        }
        return match ($this->format) {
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
        if (isset($this->extraMeta['mal_score']) && is_numeric($this->extraMeta['mal_score'])) {
            $val = (float)$this->extraMeta['mal_score'];
            return $val > 10.0 ? round($val / 10.0, 2) : round($val, 2);
        }
        if ($this->averageScore !== null && $this->averageScore > 0) {
            return $this->averageScore > 10.0 ? round($this->averageScore / 10.0, 2) : round($this->averageScore, 2);
        }
        return null;
    }

    public function getImdbScore(): ?float
    {
        if (isset($this->extraMeta['imdb_score']) && is_numeric($this->extraMeta['imdb_score'])) {
            $val = (float)$this->extraMeta['imdb_score'];
            if ($val > 0) {
                return round($val, 1);
            }
        }
        return null;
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
            $slug = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '_', $raw));
            $key = 'media.genres.' . $slug;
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
        if (!empty($this->extraMeta['mal_url']) && is_string($this->extraMeta['mal_url'])) {
            return $this->extraMeta['mal_url'];
        }
        if (!empty($this->extraMeta['jikan_url']) && is_string($this->extraMeta['jikan_url'])) {
            return $this->extraMeta['jikan_url'];
        }
        if ($this->malId !== null && $this->malId > 0) {
            return 'https://myanimelist.net/' . $this->type->value . '/' . $this->malId;
        }
        return null;
    }

    public function getImdbUrl(): ?string
    {
        if (!empty($this->extraMeta['imdb_url']) && is_string($this->extraMeta['imdb_url'])) {
            return $this->extraMeta['imdb_url'];
        }
        if (!empty($this->extraMeta['imdb_id']) && is_string($this->extraMeta['imdb_id'])) {
            return 'https://www.imdb.com/title/' . $this->extraMeta['imdb_id'] . '/';
        }
        return null;
    }

    public function getKitsuUrl(): ?string
    {
        if (!empty($this->extraMeta['kitsu_url']) && is_string($this->extraMeta['kitsu_url'])) {
            return $this->extraMeta['kitsu_url'];
        }
        if (!empty($this->extraMeta['kitsu_slug']) && is_string($this->extraMeta['kitsu_slug'])) {
            return 'https://kitsu.app/' . $this->type->value . '/' . $this->extraMeta['kitsu_slug'];
        }
        if ($this->kitsuId !== null && $this->kitsuId !== '') {
            return 'https://kitsu.app/' . $this->type->value . '/' . $this->kitsuId;
        }
        return null;
    }

    public function getAnilistUrl(): ?string
    {
        if (!empty($this->extraMeta['anilist_url']) && is_string($this->extraMeta['anilist_url'])) {
            return $this->extraMeta['anilist_url'];
        }
        if ($this->anilistId !== null && $this->anilistId > 0) {
            return 'https://anilist.co/' . $this->type->value . '/' . $this->anilistId;
        }
        return null;
    }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }
}
