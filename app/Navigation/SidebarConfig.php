<?php

declare(strict_types=1);

namespace App\Navigation;

class SidebarConfig
{
    private array $sections = [];

    public function __construct()
    {
        $this->loadDefaultConfig();
    }

    public static function create(): self
    {
        return new self();
    }

    public function loadDefaultConfig(): void
    {
        
        $this->addSection('general', 'admin.nav.general', [
            [
                'key' => 'dashboard',
                'route' => 'admin.dashboard',
                'label' => 'admin.nav.dashboard',
                'icon' => 'fa-chart-line',
            ],
            [
                'key' => 'ui_showcase',
                'route' => 'admin.ui_showcase',
                'label' => 'admin.nav.ui_showcase',
                'icon' => 'fa-palette',
            ],
        ]);

        
        $this->addSection('content', 'admin.nav.content', [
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
                'route' => 'admin.polls',
                'label' => 'admin.nav.content_tools',
                'icon' => 'fa-toolbox',
                'children' => [
                    [
                        'key' => 'polls',
                        'route' => 'admin.polls',
                        'label' => 'admin.modules.polls.title',
                        'icon' => 'fa-square-poll-vertical',
                        'plugin' => 'poll',
                    ],
                    [
                        'key' => 'announcements',
                        'route' => 'admin.announcements',
                        'label' => 'admin.modules.announcements.title',
                        'icon' => 'fa-bullhorn',
                        'plugin' => 'announcement',
                    ],
                    [
                        'key' => 'media',
                        'route' => 'admin.media',
                        'label' => 'admin.modules.media.title',
                        'icon' => 'fa-images',
                    ],
                    [
                        'key' => 'forum_overview',
                        'route' => 'admin.plugins.forum_overview',
                        'label' => 'plugins.forum_overview.admin_title',
                        'icon' => 'fa-table-columns',
                        'plugin' => 'forum_overview',
                    ],
                ],
            ],
        ]);

        
        $this->addSection('members', 'admin.nav.members', [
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
        ]);

        
        $this->addSection('appearance', 'admin.nav.appearance', [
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
                        'key' => 'plugins',
                        'route' => 'admin.plugins',
                        'label' => 'admin.nav.plugins',
                        'icon' => 'fa-puzzle-piece',
                    ],
                    [
                        'key' => 'custom_pages',
                        'route' => 'admin.custom_pages',
                        'label' => 'admin.modules.custom_pages.title',
                        'icon' => 'fa-file-code',
                        'plugin' => 'page-builder',
                    ],
                ],
            ],
        ]);

        
        $this->addSection('communication', 'admin.nav.communication', [
            [
                'key' => 'social',
                'route' => 'admin.social',
                'label' => 'admin.nav.social',
                'icon' => 'fa-share-nodes',
                'plugin' => 'social-media',
            ],
            [
                'key' => 'webhooks_group',
                'route' => 'admin.webhooks',
                'label' => 'admin.nav.webhooks_group',
                'icon' => 'fa-satellite-dish',
                'children' => [
                    [
                        'key' => 'webhooks',
                        'route' => 'admin.webhooks',
                        'label' => 'admin.modules.webhooks.title',
                        'icon' => 'fa-satellite-dish',
                        'plugin' => 'webhook',
                    ],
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
                    [
                        'key' => 'mail_test',
                        'route' => 'admin.mail_test',
                        'label' => 'admin.modules.mail_test.title',
                        'icon' => 'fa-paper-plane',
                        'plugin' => 'mail-tester',
                    ],
                    [
                        'key' => 'bot_notifications',
                        'route' => 'admin.bot_notifications',
                        'label' => 'plugins.bot_notifier.title',
                        'icon' => 'fa-robot',
                        'plugin' => 'bot_notifier',
                    ],
                ],
            ],
        ]);

        
        $this->addSection('system', 'admin.nav.system', [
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
                        'key' => 'honeypot',
                        'route' => 'admin.honeypot',
                        'label' => 'admin.modules.honeypot.title',
                        'icon' => 'fa-shield-virus',
                        'plugin' => 'honeypot',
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
                        'key' => 'analytics',
                        'route' => 'admin.analytics',
                        'label' => 'admin.analytics.title',
                        'icon' => 'fa-chart-column',
                        'plugin' => 'analytics_dashboard',
                    ],
                    [
                        'key' => 'ai_assistant',
                        'route' => 'admin.ai_assistant',
                        'label' => 'plugins.ai_assistant.settings_title',
                        'icon' => 'fa-wand-magic-sparkles',
                        'plugin' => 'ai_assistant',
                    ],
                    [
                        'key' => 'reputation_store',
                        'route' => 'admin.reputation_store',
                        'label' => 'plugins.reputation_store.admin_title',
                        'icon' => 'fa-store',
                        'plugin' => 'reputation_store',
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
        ]);
    }

    public function addSection(string $key, string $titleLabel, array $items = []): self
    {
        $this->sections[$key] = [
            'key' => $key,
            'title' => $titleLabel,
            'items' => $items,
        ];
        return $this;
    }

    public function addItem(string $sectionKey, array $item): self
    {
        if (isset($this->sections[$sectionKey])) {
            $this->sections[$sectionKey]['items'][] = $item;
        }
        return $this;
    }

    public function getSections(): array
    {
        return $this->sections;
    }
}
