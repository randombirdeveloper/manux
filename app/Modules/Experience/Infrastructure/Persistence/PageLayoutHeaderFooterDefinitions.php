<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class PageLayoutHeaderFooterDefinitions
{
    public static function header(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-header',
                    'settings' => ['background' => 'transparent', 'full_width' => true],
                    'rows' => [
                        [
                            'id' => 'row-header',
                            'columns' => [
                                [
                                    'id' => 'col-header',
                                    'widgets' => [
                                        ['id' => 'w-header', 'component' => 'header', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function footer(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-footer',
                    'settings' => ['background' => 'transparent', 'full_width' => true],
                    'rows' => [
                        [
                            'id' => 'row-footer',
                            'columns' => [
                                [
                                    'id' => 'col-footer',
                                    'widgets' => [
                                        ['id' => 'w-footer', 'component' => 'footer', 'props' => []],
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
