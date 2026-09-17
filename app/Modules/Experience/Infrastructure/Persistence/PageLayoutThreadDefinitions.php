<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class PageLayoutThreadDefinitions
{
    public static function threadsIndex(): array
    {
        return [
            'sections' => [
                [
                    'id' => 'sec-threads-main',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-threads-breadcrumb',
                            'columns' => [
                                [
                                    'id' => 'col-threads-breadcrumb',
                                    'widgets' => [
                                        ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'row-threads-body',
                            'columns' => [
                                [
                                    'id' => 'col-threads-content',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        ['id' => 'w-threads-list', 'component' => 'thread-list', 'props' => ['limit' => 20, 'show_filters' => true, 'presentation' => 'discussion-index']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-threads-stats',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-threads-stats',
                            'columns' => [
                                [
                                    'id' => 'col-threads-stats',
                                    'widgets' => [
                                        ['id' => 'w-threads-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function threadDetail(bool $withSettings = false): array
    {
        $statsColumn = [
            'id' => 'col-thread-stats',
            'widgets' => [
                ['id' => 'w-thread-stats', 'component' => 'forum-stats', 'props' => ['scope' => 'global']],
            ],
        ];

        if ($withSettings) {
            $statsColumn['settings'] = ['span' => 12];
        }

        return [
            'sections' => [
                [
                    'id' => 'sec-thread-detail',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-thread-detail-breadcrumb',
                            'columns' => [
                                [
                                    'id' => 'col-thread-detail-breadcrumb',
                                    'widgets' => [
                                        ['id' => 'w-breadcrumb', 'component' => 'breadcrumb', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'row-thread-detail-body',
                            'columns' => [
                                [
                                    'id' => 'col-thread-content',
                                    'settings' => ['span' => 12],
                                    'widgets' => [
                                        ['id' => 'w-thread-header', 'component' => 'thread-header', 'props' => []],
                                        ['id' => 'w-post-list', 'component' => 'post-list', 'props' => []],
                                        ['id' => 'w-reply-editor', 'component' => 'reply-editor', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'sec-thread-stats',
                    'settings' => ['background' => 'transparent', 'full_width' => false],
                    'rows' => [
                        [
                            'id' => 'row-thread-stats',
                            'columns' => [$statsColumn],
                        ],
                    ],
                ],
            ],
        ];
    }
}
