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
                'label' => 'admin.nav.categories',
                'icon' => 'fa-folder-tree',
                'children' => [
                    [
                        'key' => 'categories',
                        'route' => 'admin.categories',
                        'label' => 'admin.nav.categories_list',
                        'icon' => 'fa-list',
                    ],
                ],
            ],
            [
                'key' => 'topics',
                'route' => 'admin.topics',
                'label' => 'admin.nav.topics',
                'icon' => 'fa-comments',
            ],
        ]);

        $this->addSection('members', 'admin.nav.members', [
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
        ]);

        $this->addSection('appearance', 'admin.nav.appearance', [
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
        ]);

        $this->addSection('system', 'admin.nav.system', [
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
            [
                'key' => 'social',
                'route' => 'admin.social',
                'label' => 'admin.nav.social',
                'icon' => 'fa-share-nodes',
            ],
            [
                'key' => 'private_messages',
                'route' => 'admin.private_messages',
                'label' => 'admin.nav.private_messages',
                'icon' => 'fa-paper-plane',
            ],
            [
                'key' => 'settings_parent',
                'route' => 'admin.settings',
                'label' => 'admin.nav.settings',
                'icon' => 'fa-sliders',
                'children' => [
                    [
                        'key' => 'settings',
                        'route' => 'admin.settings',
                        'label' => 'admin.nav.settings_general',
                        'icon' => 'fa-gear',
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
