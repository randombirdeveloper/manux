<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogSearchScope: string
{
    case GENERAL = 'general';
    case TITLE = 'title';
    case CONTENT = 'content';
    case AUTHOR = 'author';
    case TAG = 'tag';

    public function label(): string
    {
        return match ($this) {
            self::GENERAL => __('blog.search.scope_general'),
            self::TITLE => __('blog.search.scope_title'),
            self::CONTENT => __('blog.search.scope_content'),
            self::AUTHOR => __('blog.search.scope_author'),
            self::TAG => __('blog.search.scope_tag'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $scope): array => [
                'value' => $scope->value,
                'label' => $scope->label(),
            ],
            self::cases()
        );
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::GENERAL;
        }

        return self::tryFrom(trim($value)) ?? self::GENERAL;
    }
}
