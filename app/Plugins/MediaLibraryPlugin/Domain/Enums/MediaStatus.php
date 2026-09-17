<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaStatus: string
{
    case FINISHED = 'finished';
    case RELEASING = 'releasing';
    case NOT_YET_RELEASED = 'not_yet_released';
    case CANCELLED = 'cancelled';
    case HIATUS = 'hiatus';

    public function label(): string
    {
        return match ($this) {
            self::FINISHED => __('media.status.finished'),
            self::RELEASING => __('media.status.releasing'),
            self::NOT_YET_RELEASED => __('media.status.not_yet_released'),
            self::CANCELLED => __('media.status.cancelled'),
            self::HIATUS => __('media.status.hiatus'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            self::cases()
        );
    }
}
