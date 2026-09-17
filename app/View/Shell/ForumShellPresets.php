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
                        'children' => [],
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
                                'children' => [],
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
            scope: LayoutDocumentV3::SCOPE_SHELL,
            scopeKey: self::PRESET_SIDEBAR,
            theme: $theme,
            nodes: $nodes,
            componentTemplates: [],
            responsiveOverrides: [
                'tablet' => [
                    'shell-info-sidebar' => ['visibility' => 'hidden'],
                ],
                'mobile' => [
                    'shell-nav-sidebar' => ['visibility' => 'hidden'],
                    'shell-info-sidebar' => ['visibility' => 'hidden'],
                ],
            ],
            settings: ['preset' => self::PRESET_SIDEBAR]
        );
    }
}
