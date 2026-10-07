<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\DTOs;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;

class ProviderEntryDTO
{
    public function __construct(
        public MediaSourceProvider $provider,
        public string $providerItemId,
        public MediaType $type,
        public MediaFormat $format,
        public MediaStatus $status,
        public ?MediaSeason $season,
        public ?int $seasonYear,
        public string $titleRomaji,
        public ?string $titleEnglish,
        public ?string $titleNative,
        public ?string $synopsis,
        public ?string $coverImage,
        public ?string $bannerImage,
        public ?int $episodes,
        public ?float $chapters,
        public ?int $volumes,
        public ?int $duration,
        public ?float $averageScore,
        public int $popularity = 0,
        public bool $isAdult = false,
        public ?int $malId = null,
        public ?string $kitsuId = null,
        public ?string $mangadexId = null,
        public ?string $mangaupdatesId = null,
        public ?array $extraMeta = null
    ) {
    }
}
