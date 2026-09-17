<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class PageLayoutCategoryDefinitions
{
    public static function categoryDetail(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-category-main',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-cat-breadcrumb',
                            'columns' => [
                                [
                                    'id' => 'col-cat-breadcrumb',
                                    'widgets' => [
                                        ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'row-cat-body',
                            'columns' => [
                                [
                                    'id' => 'col-cat-content',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        ['id' => 'w-cat-header', 'component' => 'category-header', 'props' => []],
                                        ['id' => 'w-cat-search', 'component' => 'search-box', 'props' => []],
                                        ['id' => 'w-subcategories', 'component' => 'category-list', 'props' => ['scope' => 'subcategories', 'show_icons' => true]],
                                        ['id' => 'w-pinned-threads', 'component' => 'pinned-threads', 'props' => []],
                                        ['id' => 'w-cat-threads', 'component' => 'thread-list', 'props' => ['category_id' => 0, 'exclude_pinned' => true, 'limit' => 20]],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-category-stats',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-category-stats',
                            'columns' => [
                                [
                                    'id' => 'col-category-stats',
                                    'widgets' => [
                                        ['id' => 'w-category-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function categoriesIndex(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-categories-main',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-categories-breadcrumb',
                            'columns' => [
                                [
                                    'id' => 'col-categories-breadcrumb',
                                    'widgets' => [
                                        ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'row-categories',
                            'columns' => [
                                [
                                    'id' => 'col-categories-content',
                                    'settings' => ['span' => 8],
                                    'widgets' => [
                                        ['id' => 'w-categories-all', 'component' => 'category-list', 'props' => ['scope' => 'all', 'show_icons' => true]],
                                    ],
                                ],
                                [
                                    'id' => 'col-categories-sidebar',
                                    'settings' => ['span' => 4],
                                    'widgets' => [
                                        ['id' => 'w-cat-index-search', 'component' => 'search-box', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-categories-stats',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-categories-stats',
                            'columns' => [
                                [
                                    'id' => 'col-categories-stats',
                                    'widgets' => [
                                        ['id' => 'w-categories-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
