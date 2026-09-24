<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaFormat: string
{
    case TV = 'tv';
    case MOVIE = 'movie';
    case OVA = 'ova';
    case ONA = 'ona';
    case SPECIAL = 'special';
    case MANGA = 'manga';
    case NOVEL = 'novel';
    case ONE_SHOT = 'one_shot';
    case DOUJINSHI = 'doujinshi';
    case LIGHT_NOVEL = 'light_novel';
    case MANHWA = 'manhwa';
    case MANHUA = 'manhua';
    case WEBTOON = 'webtoon';

    public function label(): string
    {
        return match ($this) {
            self::TV => __('media.format.tv'),
            self::MOVIE => __('media.format.movie'),
            self::OVA => __('media.format.ova'),
            self::ONA => __('media.format.ona'),
            self::SPECIAL => __('media.format.special'),
            self::MANGA => __('media.format.manga'),
            self::NOVEL => __('media.format.novel'),
            self::ONE_SHOT => __('media.format.one_shot'),
            self::DOUJINSHI => __('media.format.doujinshi'),
            self::LIGHT_NOVEL => __('media.format.light_novel'),
            self::MANHWA => __('media.format.manhwa'),
            self::MANHUA => __('media.format.manhua'),
            self::WEBTOON => __('media.format.webtoon'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $format): array => [
                'value' => $format->value,
                'label' => $format->label(),
            ],
            self::cases()
        );
    }
}
