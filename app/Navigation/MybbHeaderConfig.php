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
            'key' => 'dashboard',
            'label' => 'admin.nav.dashboard',
            'icon' => 'fa-gauge',
            'route' => 'admin.dashboard',
        ]);

        
        $sidebarConfig = new SidebarConfig();
        $sections = $sidebarConfig->getSections();

        foreach ($sections as $secKey => $section) {
            $flatChildren = [];
            foreach ($section['items'] as $item) {
                if ($item['key'] === 'dashboard' || ($item['route'] ?? '') === 'admin.dashboard') {
                    continue;
                }

                if (!empty($item['children']) && is_array($item['children'])) {
                    foreach ($item['children'] as $child) {
                        $flatChildren[] = $child;
                    }
                } else {
                    $flatChildren[] = $item;
                }
            }

            if (empty($flatChildren)) {
                continue;
            }

            $tabData = [
                'key' => $secKey,
                'label' => $section['title'],
                'icon' => $this->getSectionIcon($secKey),
                'children' => [],
            ];

            if (count($flatChildren) === 1 && empty($flatChildren[0]['children'])) {
                $single = $flatChildren[0];
                $tabData['route'] = $single['route'];
                $tabData['icon'] = $single['icon'];
                if (isset($single['plugin'])) {
                    $tabData['plugin'] = $single['plugin'];
                }
                unset($tabData['children']);
            } else {
                $tabData['children'] = $flatChildren;
            }

            $this->addTab($secKey, $tabData);
        }
    }

    private function getSectionIcon(string $secKey): string
    {
        return match ($secKey) {
            'general' => 'fa-chart-line',
            'content' => 'fa-folder-tree',
            'members' => 'fa-users-gear',
            'appearance' => 'fa-masks-theater',
            'communication' => 'fa-satellite-dish',
            'system' => 'fa-server',
            default => 'fa-circle',
        };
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
