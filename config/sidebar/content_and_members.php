<?php

declare(strict_types=1);

return [
    'general' => [
        'key' => 'general',
        'title' => 'admin.nav.general',
        'items' => [
            [
                'key' => 'dashboard',
                'route' => 'admin.dashboard',
                'label' => 'admin.nav.dashboard',
                'icon' => 'fa-chart-line',
            ],
        ],
    ],
    'content' => [
        'key' => 'content',
        'title' => 'admin.nav.content',
        'items' => [
            [
                'key' => 'categories_parent',
                'route' => 'admin.categories',
                'label' => 'admin.nav.content_group',
                'icon' => 'fa-folder-tree',
                'children' => [
                    [
                        'key' => 'categories',
                        'route' => 'admin.categories',
                        'label' => 'admin.nav.categories_list',
                        'icon' => 'fa-list',
                    ],
                    [
                        'key' => 'topics',
                        'route' => 'admin.topics',
                        'label' => 'admin.nav.topics',
                        'icon' => 'fa-comments',
                    ],
                    [
                        'key' => 'tags',
                        'route' => 'admin.tags',
                        'label' => 'admin.modules.tags.title',
                        'icon' => 'fa-tags',
                    ],
                    [
                        'key' => 'prefixes',
                        'route' => 'admin.prefixes',
                        'label' => 'admin.modules.prefixes.title',
                        'icon' => 'fa-hashtag',
                    ],
                    [
                        'key' => 'post_revisions',
                        'route' => 'admin.post_revisions',
                        'label' => 'admin.modules.post_revisions.title',
                        'icon' => 'fa-clock-rotate-left',
                    ],
                ],
            ],
            [
                'key' => 'content_tools',
                'route' => '',
                'label' => 'admin.nav.content_tools',
                'icon' => 'fa-toolbox',
                'children' => [],
            ],
        ],
    ],
    'members' => [
        'key' => 'members',
        'title' => 'admin.nav.members',
        'items' => [
            [
                'key' => 'members_group',
                'route' => 'admin.members',
                'label' => 'admin.nav.members_group',
                'icon' => 'fa-users-gear',
                'children' => [
                    [
                        'key' => 'members',
                        'route' => 'admin.members',
                        'label' => 'admin.nav.members_list',
                        'icon' => 'fa-users',
                    ],
                    [
                        'key' => 'roles',
                        'route' => 'admin.roles',
                        'label' => 'admin.nav.roles',
                        'icon' => 'fa-user-shield',
                    ],
                    [
                        'key' => 'moderation',
                        'route' => 'admin.moderation',
                        'label' => 'admin.modules.moderation.title',
                        'icon' => 'fa-gavel',
                    ],
                ],
            ],
            [
                'key' => 'community_group',
                'route' => 'admin.badges',
                'label' => 'admin.nav.community_group',
                'icon' => 'fa-award',
                'children' => [
                    [
                        'key' => 'badges',
                        'route' => 'admin.badges',
                        'label' => 'admin.modules.badges.title',
                        'icon' => 'fa-award',
                    ],
                    [
                        'key' => 'tokens',
                        'route' => 'admin.tokens',
                        'label' => 'admin.modules.tokens.title',
                        'icon' => 'fa-key',
                    ],
                    [
                        'key' => 'private_messages',
                        'route' => 'admin.private_messages',
                        'label' => 'admin.nav.private_messages',
                        'icon' => 'fa-paper-plane',
                    ],
                ],
            ],
        ],
    ],
];
