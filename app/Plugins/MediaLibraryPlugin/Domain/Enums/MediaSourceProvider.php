<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaSourceProvider: string
{
    case JIKAN = 'jikan';
    case MAL = 'mal';
    case KITSU = 'kitsu';
    case MANGADEX = 'mangadex';
    case MANGAUPDATES = 'mangaupdates';

    public function label(): string
    {
        return match ($this) {
            self::JIKAN => __('media.provider.jikan'),
            self::MAL => __('media.provider.mal'),
            self::KITSU => __('media.provider.kitsu'),
            self::MANGADEX => __('media.provider.mangadex'),
            self::MANGAUPDATES => __('media.provider.mangaupdates'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function supportsType(MediaType $type): bool
    {
        return match ($this) {
            self::JIKAN, self::MAL, self::KITSU => true,
            self::MANGADEX, self::MANGAUPDATES => $type === MediaType::MANGA,
        };
    }
}
