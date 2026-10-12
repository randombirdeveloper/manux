<?php

declare(strict_types=1);

namespace App\View\Shell;

use App\Modules\Experience\Domain\Model\LayoutDocumentV3;

final class ForumShellPresets
{
    public const PRESET_CLASSIC = 'classic';
    public const PRESET_SIDEBAR = 'sidebar';

    public static function getPreset(string $presetName = self::PRESET_CLASSIC, string $theme = 'default'): LayoutDocumentV3
    {
        return match ($presetName) {
            self::PRESET_SIDEBAR => self::getSidebarPreset($theme),
            default => self::getClassicPreset($theme),
        };
    }

    public static function getClassicPreset(string $theme = 'default'): LayoutDocumentV3
    {
        $nodes = [
            [
                'id' => 'shell-topbar',
                'type' => 'container',
                'role' => 'topbar',
                'props' => ['visible' => true],
                'children' => [],
            ],
            [
                'id' => 'shell-header',
                'type' => 'container',
                'role' => 'header',
                'props' => ['variant' => 'classic', 'sticky' => false],
                'children' => [
                    ['id' => 'hdr-brand', 'type' => 'component', 'name' => 'header-brand', 'props' => []],
                    ['id' => 'hdr-search', 'type' => 'component', 'name' => 'quick-search', 'props' => []],
                    ['id' => 'hdr-nav', 'type' => 'component', 'name' => 'header-nav', 'props' => []],
                    ['id' => 'hdr-user', 'type' => 'component', 'name' => 'header-user-menu', 'props' => []],
                ],
            ],
            [
                'id' => 'shell-body-wrapper',
                'type' => 'container',
                'role' => 'body_wrapper',
                'props' => ['layout_mode' => 'classic'],
                'children' => [
                    [
                        'id' => 'shell-before-content',
                        'type' => 'container',
                        'role' => 'before_content',
                        'props' => [],
                        'children' => [],
                    ],
                    [
                        'id' => 'shell-main-container',
                        'type' => 'container',
                        'role' => 'main',
                        'props' => ['is_system_main' => true],
                        'children' => self::getDefaultContentNodes(),
                    ],
                    [
                        'id' => 'shell-after-content',
                        'type' => 'container',
                        'role' => 'after_content',
                        'props' => [],
                        'children' => [],
                    ],
                ],
            ],
            [
                'id' => 'shell-footer',
                'type' => 'container',
                'role' => 'footer',
                'props' => ['variant' => 'classic'],
                'children' => [
                    ['id' => 'ftr-main', 'type' => 'component', 'name' => 'footer-columns', 'props' => []],
                ],
            ],
        ];

        $componentTemplates = [
            'postbit' => [
                'id' => 'tpl-postbit-classic',
                'elements' => [
                    ['id' => 'pb-author', 'type' => 'author_card', 'order' => 1],
                    ['id' => 'pb-meta', 'type' => 'meta_info', 'order' => 2],
                    ['id' => 'pb-body', 'type' => 'post_body', 'order' => 3],
                    ['id' => 'pb-actions', 'type' => 'action_bar', 'order' => 4],
                ],
            ],
        ];

        return new LayoutDocumentV3(
            scope: LayoutDocumentV3::SCOPE_SHELL,
            scopeKey: self::PRESET_CLASSIC,
            theme: $theme,
            nodes: $nodes,
            componentTemplates: $componentTemplates,
            responsiveOverrides: [
                'mobile' => [
                    'shell-header' => ['props' => ['compact' => true]],
                ],
            ],
            settings: ['preset' => self::PRESET_CLASSIC]
        );
    }

    public static function getSidebarPreset(string $theme = 'default'): LayoutDocumentV3
    {
        $nodes = [
            [
                'id' => 'shell-header-compact',
                'type' => 'container',
                'role' => 'header',
                'props' => ['variant' => 'compact', 'sticky' => true],
                'children' => [
                    ['id' => 'hdr-compact-menu', 'type' => 'component', 'name' => 'sidebar-toggle', 'props' => []],
                    ['id' => 'hdr-compact-brand', 'type' => 'component', 'name' => 'header-brand', 'props' => []],
                    ['id' => 'hdr-compact-search', 'type' => 'component', 'name' => 'quick-search', 'props' => []],
                    ['id' => 'hdr-compact-user', 'type' => 'component', 'name' => 'header-user-menu', 'props' => []],
                ],
            ],
            [
                'id' => 'shell-sidebar-layout',
                'type' => 'container',
                'role' => 'body_wrapper',
                'props' => ['layout_mode' => 'sidebar'],
                'children' => [
                    [
                        'id' => 'shell-nav-sidebar',
                        'type' => 'container',
                        'role' => 'sidebar_left',
                        'props' => ['collapsible' => true, 'width' => '260px'],
                        'children' => [
                            ['id' => 'nav-links', 'type' => 'component', 'name' => 'navigation-links', 'props' => []],
                            ['id' => 'nav-categories', 'type' => 'component', 'name' => 'category-tree-nav', 'props' => []],
                        ],
                    ],
                    [
                        'id' => 'shell-main-area',
                        'type' => 'container',
                        'role' => 'main_wrapper',
                        'children' => [
                            [
                                'id' => 'shell-before-content',
                                'type' => 'container',
                                'role' => 'before_content',
                                'props' => [],
                                'children' => [],
                            ],
                            [
                                'id' => 'shell-main-container',
                                'type' => 'container',
                                'role' => 'main',
                                'props' => ['is_system_main' => true],
                                'children' => self::getDefaultContentNodes(),
                            ],
                            [
                                'id' => 'shell-after-content',
                                'type' => 'container',
                                'role' => 'after_content',
                                'props' => [],
                                'children' => [],
                            ],
                        ],
                    ],
                    [
                        'id' => 'shell-info-sidebar',
                        'type' => 'container',
                        'role' => 'sidebar_right',
                        'props' => ['width' => '300px'],
                        'children' => [
                            ['id' => 'w-forum-stats', 'type' => 'component', 'name' => 'forum-stats', 'props' => ['columns' => 2]],
                            ['id' => 'w-active-users', 'type' => 'component', 'name' => 'active-users', 'props' => []],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'shell-footer',
                'type' => 'container',
                'role' => 'footer',
                'props' => ['variant' => 'sidebar'],
                'children' => [
                    ['id' => 'ftr-compact', 'type' => 'component', 'name' => 'footer-compact', 'props' => []],
                ],
            ],
        ];

        return new LayoutDocumentV3(
            LayoutDocumentV3::SCOPE_SHELL,
            self::PRESET_SIDEBAR,
            $theme,
            $nodes,
            [],
            [
                'tablet' => ['shell-info-sidebar' => ['visibility' => 'hidden']],
                'mobile' => ['shell-nav-sidebar' => ['visibility' => 'hidden'], 'shell-info-sidebar' => ['visibility' => 'hidden']],
            ],
            ['preset' => self::PRESET_SIDEBAR]
        );
    }

    public static function getDefaultContentNodes(): array
    {
        return [
            [
                'id' => 'sec-hero', 'type' => 'container', 'role' => 'section',
                'props' => ['background' => 'transparent', 'full_width' => false],
                'children' => [
                    [
                        'id' => 'row-hero', 'type' => 'container', 'role' => 'row', 'props' => ['gap' => 'md', 'align' => 'stretch'],
                        'children' => [
                            [
                                'id' => 'col-hero', 'type' => 'container', 'role' => 'column', 'props' => ['span' => 12],
                                'children' => [
                                    ['id' => 'w-hero', 'type' => 'component', 'name' => 'hero', 'props' => ['align' => 'left']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'sec-blog-slider', 'type' => 'container', 'role' => 'section',
                'props' => ['background' => 'transparent', 'full_width' => false],
                'children' => [
                    [
                        'id' => 'row-blog-slider', 'type' => 'container', 'role' => 'row', 'props' => ['gap' => 'md', 'align' => 'stretch'],
                        'children' => [
                            [
                                'id' => 'col-blog-slider', 'type' => 'container', 'role' => 'column', 'props' => ['span' => 12],
                                'children' => [
                                    ['id' => 'w-blog-slider', 'type' => 'component', 'name' => 'blog_slider', 'props' => ['enabled' => true, 'period' => '30d', 'limit' => 5, 'autoplay' => false]],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'sec-main', 'type' => 'container', 'role' => 'section',
                'props' => ['background' => 'transparent', 'full_width' => false],
                'children' => [
                    [
                        'id' => 'row-main', 'type' => 'container', 'role' => 'row', 'props' => ['gap' => 'md', 'align' => 'stretch'],
                        'children' => [
                            [
                                'id' => 'col-content', 'type' => 'container', 'role' => 'column', 'props' => ['span' => 8, 'span_wide' => 8],
                                'children' => [
                                    ['id' => 'w-overview', 'type' => 'component', 'name' => 'forum-overview', 'props' => ['mode' => 'tabs']],
                                    ['id' => 'w-categories', 'type' => 'component', 'name' => 'category-list', 'props' => ['show_icons' => true, 'show_subcategories' => false, 'columns' => 3, 'layout' => 'grid', 'limit' => 0]],
                                ],
                            ],
                            [
                                'id' => 'col-sidebar', 'type' => 'container', 'role' => 'column', 'props' => ['span' => 4, 'span_wide' => 4],
                                'children' => [
                                    ['id' => 'w-announcement', 'type' => 'component', 'name' => 'announcement', 'props' => []],
                                    ['id' => 'w-active-members', 'type' => 'component', 'name' => 'active-members', 'props' => []],
                                    ['id' => 'w-leaderboard', 'type' => 'component', 'name' => 'leaderboard', 'props' => []],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'id' => 'sec-forum-stats', 'type' => 'container', 'role' => 'section',
                'props' => ['background' => 'transparent', 'full_width' => false],
                'children' => [
                    [
                        'id' => 'row-forum-stats', 'type' => 'container', 'role' => 'row', 'props' => ['gap' => 'md', 'align' => 'stretch'],
                        'children' => [
                            [
                                'id' => 'col-forum-stats', 'type' => 'container', 'role' => 'column', 'props' => ['span' => 12],
                                'children' => [
                                    ['id' => 'w-forum-stats', 'type' => 'component', 'name' => 'forum-stats', 'props' => ['scope' => 'global', 'columns' => 4]],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
