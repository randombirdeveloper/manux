<?php

declare(strict_types=1);

return [
    'appearance' => [
        'key' => 'appearance',
        'title' => 'admin.nav.appearance',
        'items' => [
            [
                'key' => 'appearance_group',
                'route' => 'admin.themes',
                'label' => 'admin.nav.appearance_group',
                'icon' => 'fa-masks-theater',
                'children' => [
                    [
                        'key' => 'themes',
                        'route' => 'admin.themes',
                        'label' => 'admin.nav.themes',
                        'icon' => 'fa-masks-theater',
                    ],
                    [
                        'key' => 'themes_layout',
                        'route' => 'admin.themes.layout',
                        'label' => 'theme.layout_selector.title',
                        'icon' => 'fa-table-columns',
                    ],
                    [
                        'key' => 'login_appearance',
                        'route' => 'admin.login_appearance.index',
                        'label' => 'admin.nav.login_appearance',
                        'icon' => 'fa-image',
                    ],
                    [
                        'key' => 'plugins',
                        'route' => 'admin.plugins',
                        'label' => 'admin.nav.plugins',
                        'icon' => 'fa-puzzle-piece',
                    ],
                ],
            ],
        ],
    ],
    'communication' => [
        'key' => 'communication',
        'title' => 'admin.nav.communication',
        'items' => [
            [
                'key' => 'webhooks_group',
                'route' => 'admin.webhook_deliveries',
                'label' => 'admin.nav.webhooks_group',
                'icon' => 'fa-satellite-dish',
                'children' => [
                    [
                        'key' => 'webhook_deliveries',
                        'route' => 'admin.webhook_deliveries',
                        'label' => 'admin.modules.webhook_deliveries.title',
                        'icon' => 'fa-truck-fast',
                    ],
                ],
            ],
            [
                'key' => 'notifications_group',
                'route' => 'admin.notification_templates',
                'label' => 'admin.nav.notifications_group',
                'icon' => 'fa-envelope-open-text',
                'children' => [
                    [
                        'key' => 'mail_templates',
                        'route' => 'admin.mail_templates',
                        'label' => 'admin.nav.mail_templates',
                        'icon' => 'fa-envelope',
                    ],
                    [
                        'key' => 'notification_templates',
                        'route' => 'admin.notification_templates',
                        'label' => 'admin.modules.notification_templates.title',
                        'icon' => 'fa-envelope-open-text',
                    ],
                    [
                        'key' => 'outbox',
                        'route' => 'admin.outbox',
                        'label' => 'admin.modules.outbox.title',
                        'icon' => 'fa-arrows-split-up-and-left',
                    ],
                ],
            ],
        ],
    ],
    'system' => [
        'key' => 'system',
        'title' => 'admin.nav.system',
        'items' => [
            [
                'key' => 'security_group',
                'route' => 'admin.security',
                'label' => 'admin.nav.security_group',
                'icon' => 'fa-shield-halved',
                'children' => [
                    [
                        'key' => 'security',
                        'route' => 'admin.security',
                        'label' => 'admin.modules.security_center.title',
                        'icon' => 'fa-shield-halved',
                    ],
                    [
                        'key' => 'maintenance',
                        'route' => 'admin.maintenance',
                        'label' => 'admin.modules.maintenance.title',
                        'icon' => 'fa-wrench',
                    ],
                ],
            ],
            [
                'key' => 'system_tools_group',
                'route' => 'admin.system',
                'label' => 'admin.nav.system_tools_group',
                'icon' => 'fa-server',
                'children' => [
                    [
                        'key' => 'system',
                        'route' => 'admin.system',
                        'label' => 'admin.modules.system.title',
                        'icon' => 'fa-server',
                    ],
                    [
                        'key' => 'queue',
                        'route' => 'admin.queue',
                        'label' => 'admin.modules.queue.title',
                        'icon' => 'fa-layer-group',
                    ],
                    [
                        'key' => 'backups',
                        'route' => 'admin.backups',
                        'label' => 'admin.modules.backups.title',
                        'icon' => 'fa-database',
                    ],
                    [
                        'key' => 'search',
                        'route' => 'admin.search',
                        'label' => 'admin.modules.search.title',
                        'icon' => 'fa-magnifying-glass',
                    ],
                    [
                        'key' => 'audit',
                        'route' => 'admin.audit',
                        'label' => 'admin.modules.audit.title',
                        'icon' => 'fa-clipboard-check',
                    ],
                    [
                        'key' => 'logs',
                        'route' => 'admin.logs',
                        'label' => 'admin.modules.logs.title',
                        'icon' => 'fa-file-lines',
                    ],
                ],
            ],
            [
                'key' => 'settings_group',
                'route' => 'admin.settings',
                'label' => 'admin.nav.settings_group',
                'icon' => 'fa-sliders',
                'children' => [
                    [
                        'key' => 'settings',
                        'route' => 'admin.settings',
                        'label' => 'admin.nav.settings_general',
                        'icon' => 'fa-gear',
                    ],
                    [
                        'key' => 'languages',
                        'route' => 'admin.languages',
                        'label' => 'admin.nav.languages',
                        'icon' => 'fa-language',
                    ],
                    [
                        'key' => 'contact',
                        'route' => 'admin.contact',
                        'label' => 'admin.nav.contact',
                        'icon' => 'fa-headset',
                    ],
                ],
            ],
        ],
    ],
];
