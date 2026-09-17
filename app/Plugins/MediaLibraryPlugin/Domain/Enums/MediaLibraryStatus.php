<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaLibraryStatus: string
{
    case WATCHING = 'watching';
    case COMPLETED = 'completed';
    case PAUSED = 'paused';
    case DROPPED = 'dropped';
    case PLAN_TO_WATCH = 'plan_to_watch';
    case READING = 'reading';
    case PLAN_TO_READ = 'plan_to_read';
    case REWATCHING = 'rewatching';
    case REREADING = 'rereading';

    public function label(): string
    {
        return match ($this) {
            self::WATCHING => __('media.lib_status.watching'),
            self::COMPLETED => __('media.lib_status.completed'),
            self::PAUSED => __('media.lib_status.paused'),
            self::DROPPED => __('media.lib_status.dropped'),
            self::PLAN_TO_WATCH => __('media.lib_status.plan_to_watch'),
            self::READING => __('media.lib_status.reading'),
            self::PLAN_TO_READ => __('media.lib_status.plan_to_read'),
            self::REWATCHING => __('media.lib_status.rewatching'),
            self::REREADING => __('media.lib_status.rereading'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function forType(MediaType $type): array
    {
        if ($type === MediaType::MANGA) {
            return [
                self::READING,
                self::COMPLETED,
                self::PAUSED,
                self::DROPPED,
                self::PLAN_TO_READ,
                self::REREADING,
            ];
        }

        return [
            self::WATCHING,
            self::COMPLETED,
            self::PAUSED,
            self::DROPPED,
            self::PLAN_TO_WATCH,
            self::REWATCHING,
        ];
    }
}
