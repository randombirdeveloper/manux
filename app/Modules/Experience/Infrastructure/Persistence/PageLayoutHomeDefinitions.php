<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

final class PageLayoutHomeDefinitions
{
    public static function homeLayout(bool $includeBlogSlider = true): array
    {
        $announcementTitle = function_exists('__') ? (string)__('theme.community.announcements') : 'Announcements';
        $announcementContent = function_exists('__') ? (string)__('theme.community.announcement_welcome') : 'Welcome to our community!';
        $announcementBadge = function_exists('__') ? (string)__('theme.community.announcements') : 'Notice';
        $activeMembersTitle = function_exists('__') ? (string)__('theme.community.title') : 'Community Members';

        $sections = [
            [
                'id' => 'sec-hero',
                'settings' => ['background' => 'transparent', 'full_width' => false],
                'rows' => [
                    [
                        'id' => 'row-hero',
                        'columns' => [
                            [
                                'id' => 'col-hero',
                                'widgets' => [
                                    [
                                        'id' => 'w-hero',
                                        'component' => 'hero',
                                        'props' => ['align' => 'left'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'sec-main',
                'settings' => ['background' => 'transparent', 'full_width' => false],
                'rows' => [
                    [
                        'id' => 'row-main',
                        'columns' => [
                            [
                                'id' => 'col-content',
                                'settings' => ['span' => 8, 'span_wide' => 8],
                                'widgets' => [
                                    [
                                        'id' => 'w-overview',
                                        'component' => 'forum-overview',
                                        'props' => [
                                            'mode' => 'tabs',
                                            'enabled_tabs' => [
                                                'recent_topics',
                                                'active_topics',
                                                'recent_replies',
                                                'most_replied_topics',
                                                'most_viewed_topics',
                                                'unanswered_topics',
                                            ],
                                        ],
                                    ],
                                    [
                                        'id' => 'w-categories',
                                        'component' => 'category-list',
                                        'props' => ['scope' => 'showcase', 'layout' => 'showcase', 'show_icons' => true, 'show_subcategories' => true, 'columns' => 2, 'limit' => 10],
                                    ],
                                ],
                            ],
                            [
                                'id' => 'col-sidebar',
                                'settings' => ['span' => 4, 'span_wide' => 4],
                                'widgets' => [
                                    [
                                        'id' => 'w-announcement',
                                        'component' => 'announcement',
                                        'props' => [
                                            'title' => $announcementTitle,
                                            'content' => $announcementContent,
                                            'badge' => $announcementBadge,
                                        ],
                                    ],
                                    [
                                        'id' => 'w-forum-sidebar',
                                        'component' => 'forum-sidebar',
                                        'props' => [],
                                    ],
                                    [
                                        'id' => 'w-active-members',
                                        'component' => 'active-members',
                                        'props' => [
                                            'title' => $activeMembersTitle,
                                            'limit' => 12,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        if ($includeBlogSlider) {
            $sections[] = [
                'id' => 'sec-blog-slider',
                'settings' => ['background' => 'transparent', 'full_width' => false],
                'rows' => [
                    [
                        'id' => 'row-blog-slider',
                        'columns' => [
                            [
                                'id' => 'col-blog-slider',
                                'widgets' => [
                                    [
                                        'id' => 'w-blog-slider',
                                        'component' => 'blog_slider',
                                        'props' => [
                                            'enabled' => true,
                                            'period' => '30d',
                                            'limit' => 5,
                                            'autoplay' => false,
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        }

        $sections[] = [
            'id' => 'sec-forum-stats',
            'settings' => ['background' => 'transparent', 'full_width' => false],
            'rows' => [
                [
                    'id' => 'row-forum-stats',
                    'columns' => [
                        [
                            'id' => 'col-forum-stats',
                            'widgets' => [
                                [
                                    'id' => 'w-forum-stats',
                                    'component' => 'forum-stats',
                                    'props' => ['scope' => 'global', 'columns' => 4],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        return [
            'settings' => [
                'community_position' => 'side',
            ],
            'sections' => $sections,
        ];
    }
}
