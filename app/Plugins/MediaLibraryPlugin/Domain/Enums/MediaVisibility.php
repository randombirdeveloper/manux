<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Enums;

enum MediaVisibility: string
{
    case PUBLIC = 'public';
    case FRIENDS_ONLY = 'friends_only';
    case PRIVATE = 'private';

    public function label(): string
    {
        return match ($this) {
            self::PUBLIC => __('media.visibility.public'),
            self::FRIENDS_ONLY => __('media.visibility.friends_only'),
            self::PRIVATE => __('media.visibility.private'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $visibility): array => [
                'value' => $visibility->value,
                'label' => $visibility->label(),
            ],
            self::cases()
        );
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::PUBLIC;
        }

        return self::tryFrom(strtolower(trim($value))) ?? self::PUBLIC;
    }
}
