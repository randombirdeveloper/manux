<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaListProfile: string
{
    case ANIME = 'anime';
    case MANGA = 'manga';
    case MIXED = 'mixed';
    case EMPTY = 'empty';

    public static function fromCounts(int $animeCount, int $mangaCount): self
    {
        if ($animeCount > $mangaCount) {
            return self::ANIME;
        }

        if ($mangaCount > $animeCount) {
            return self::MANGA;
        }

        if ($animeCount > 0) {
            return self::MIXED;
        }

        return self::EMPTY;
    }

    public function labelKey(): string
    {
        return match ($this) {
            self::ANIME => 'media.discovery.media_anime',
            self::MANGA => 'media.discovery.media_manga',
            self::MIXED => 'media.discovery.media_mixed',
            self::EMPTY => 'media.discovery.media_empty',
        };
    }
}
