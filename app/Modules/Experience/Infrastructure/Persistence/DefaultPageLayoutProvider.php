<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class DefaultPageLayoutProvider
{
    public static function get(string $pageType): array
    {
        return match ($pageType) {
            'header' => PageLayoutHeaderFooterDefinitions::header(),
            'footer' => PageLayoutHeaderFooterDefinitions::footer(),
            'category_detail', 'category_specific' => PageLayoutCategoryDefinitions::categoryDetail(),
            'categories_index' => PageLayoutCategoryDefinitions::categoriesIndex(),
            'threads_index' => PageLayoutThreadDefinitions::threadsIndex(),
            'thread_detail' => PageLayoutThreadDefinitions::threadDetail(),
            default => PageLayoutHomeDefinitions::homeLayout(true),
        };
    }
}
