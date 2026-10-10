<?php

declare(strict_types=1);

namespace App\View\PageBuilder;

enum PageType: string
{
    case HEADER = 'header';
    case HOME = 'home';
    case CATEGORIES_INDEX = 'categories_index';
    case CATEGORY_DETAIL = 'category_detail';
    case CATEGORY_SPECIFIC = 'category_specific';
    case THREADS_INDEX = 'threads_index';
    case THREAD_DETAIL = 'thread_detail';
    case LISTS_INDEX = 'lists_index';
    case FOOTER = 'footer';

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public static function isValid(string $value): bool
    {
        return self::tryFrom($value) !== null;
    }
}
