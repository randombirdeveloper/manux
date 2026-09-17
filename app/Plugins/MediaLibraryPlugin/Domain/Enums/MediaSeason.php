<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaSeason: string
{
    case WINTER = 'winter';
    case SPRING = 'spring';
    case SUMMER = 'summer';
    case FALL = 'fall';

    public function label(): string
    {
        return match ($this) {
            self::WINTER => __('media.season.winter'),
            self::SPRING => __('media.season.spring'),
            self::SUMMER => __('media.season.summer'),
            self::FALL => __('media.season.fall'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $season): array => [
                'value' => $season->value,
                'label' => $season->label(),
            ],
            self::cases()
        );
    }
}
