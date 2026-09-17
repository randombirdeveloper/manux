<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaType: string
{
    case ANIME = 'anime';
    case MANGA = 'manga';

    public function label(): string
    {
        return match ($this) {
            self::ANIME => __('media.type.anime'),
            self::MANGA => __('media.type.manga'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ],
            self::cases()
        );
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::ANIME;
        }

        return self::tryFrom(strtolower(trim($value))) ?? self::ANIME;
    }
}
