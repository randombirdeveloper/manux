<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class PageLayoutListsDefinitions
{
    public static function listsIndex(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-lists-main',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-lists-content',
                            'columns' => [
                                [
                                    'id' => 'col-lists-content',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        [
                                            'id' => 'w-media-list-discovery',
                                            'component' => 'media-list-discovery',
                                            'props' => [
                                                'initial_kind' => 'all',
                                                'initial_sort' => 'updated_desc',
                                                'limit' => 24,
                                                'show_header' => true,
                                                'show_stats' => true,
                                                'show_search' => true,
                                                'show_filters' => true,
                                                'show_create_cta' => true,
                                                'layout_mode' => 'grid',
                                            ],
                                        ],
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
