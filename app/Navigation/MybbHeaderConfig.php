<?php

declare(strict_types=1);

namespace App\Navigation;

class MybbHeaderConfig
{
    private array $tabs = [];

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
        $this->addTab('dashboard', [
            'label' => 'admin.nav.dashboard',
            'icon' => 'fa-gauge',
            'route' => 'admin.dashboard',
            'key' => 'dashboard',
        ]);

        $this->addTab('content', [
            'label' => 'admin.nav.content',
            'icon' => 'fa-comments',
            'children' => [
                ['key' => 'topics', 'route' => 'admin.topics', 'label' => 'admin.nav.topics', 'icon' => 'fa-comments'],
                ['key' => 'categories', 'route' => 'admin.categories', 'label' => 'admin.nav.categories', 'icon' => 'fa-folder-tree'],
            ]
        ]);

        $this->addTab('users', [
            'label' => 'admin.nav.members',
            'icon' => 'fa-users',
            'children' => [
                ['key' => 'members', 'route' => 'admin.members', 'label' => 'admin.nav.members_list', 'icon' => 'fa-users'],
                ['key' => 'roles', 'route' => 'admin.roles', 'label' => 'admin.nav.roles', 'icon' => 'fa-user-shield'],
            ]
        ]);

        $this->addTab('settings', [
            'label' => 'admin.nav.settings',
            'icon' => 'fa-sliders',
            'children' => [
                ['key' => 'settings', 'route' => 'admin.settings', 'label' => 'admin.nav.settings_general', 'icon' => 'fa-gear'],
                ['key' => 'languages', 'route' => 'admin.languages', 'label' => 'admin.nav.languages', 'icon' => 'fa-language'],
                ['key' => 'social', 'route' => 'admin.social', 'label' => 'admin.nav.social', 'icon' => 'fa-share-nodes'],
            ]
        ]);

        $this->addTab('appearance', [
            'label' => 'admin.nav.appearance',
            'icon' => 'fa-palette',
            'children' => [
                ['key' => 'themes', 'route' => 'admin.themes', 'label' => 'admin.nav.themes', 'icon' => 'fa-masks-theater'],
                ['key' => 'plugins', 'route' => 'admin.plugins', 'label' => 'admin.nav.plugins', 'icon' => 'fa-puzzle-piece'],
                ['key' => 'ui_showcase', 'route' => 'admin.ui_showcase', 'label' => 'admin.nav.ui_showcase', 'icon' => 'fa-wand-magic-sparkles'],
            ]
        ]);
    }

    public function addTab(string $key, array $tabData): self
    {
        $this->tabs[$key] = array_merge(['key' => $key], $tabData);
        return $this;
    }

    public function addSubItem(string $tabKey, array $item): self
    {
        if (isset($this->tabs[$tabKey])) {
            if (!isset($this->tabs[$tabKey]['children'])) {
                $this->tabs[$tabKey]['children'] = [];
            }
            $this->tabs[$tabKey]['children'][] = $item;
        }
        return $this;
    }

    public function getTabs(): array
    {
        return $this->tabs;
    }
}
