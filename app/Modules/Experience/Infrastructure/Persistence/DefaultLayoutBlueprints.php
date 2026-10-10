<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class DefaultLayoutBlueprints
{
    public static function getForPageType(string $pageType): array
    {
        return match ($pageType) {
            'header' => PageLayoutHeaderFooterDefinitions::header(),
            'footer' => PageLayoutHeaderFooterDefinitions::footer(),
            'category_detail', 'category_specific' => PageLayoutCategoryDefinitions::categoryDetail(),
            'categories_index' => PageLayoutCategoryDefinitions::categoriesIndex(),
            'threads_index' => PageLayoutThreadDefinitions::threadsIndex(),
            'thread_detail' => PageLayoutThreadDefinitions::threadDetail(true),
            'lists_index' => PageLayoutListsDefinitions::listsIndex(),
            default => PageLayoutHomeDefinitions::homeLayout(false),
        };
    }
}
