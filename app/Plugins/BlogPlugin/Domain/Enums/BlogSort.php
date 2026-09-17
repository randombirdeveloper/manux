<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogSort: string
{
    case NEWEST = 'newest';
    case OLDEST = 'oldest';
    case POPULAR = 'popular';
    case TITLE_ASC = 'title_asc';

    public function label(): string
    {
        return match ($this) {
            self::NEWEST => __('blog.common.sort_latest'),
            self::OLDEST => __('blog.common.sort_oldest'),
            self::POPULAR => __('blog.common.sort_popular'),
            self::TITLE_ASC => __('blog.common.sort_title_asc'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $sort): array => [
                'value' => $sort->value,
                'label' => $sort->label(),
            ],
            self::cases()
        );
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::NEWEST;
        }

        return self::tryFrom(trim($value)) ?? self::NEWEST;
    }
}
