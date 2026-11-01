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
        $configFile = \App\Core\Path::config('sidebar.php');
        if (file_exists($configFile)) {
            $sections = \App\Core\FileLoader::load($configFile);
            if (is_array($sections)) {
                $this->sections = $sections;
            }
        }

        $this->mergeExtensionContributions();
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

    private function mergeExtensionContributions(): void
    {
        foreach ($this->sections as $secKey => $section) {
            foreach (($section['items'] ?? []) as $itemIdx => $item) {
                if (!isset($item['order'])) {
                    $this->sections[$secKey]['items'][$itemIdx]['order'] = ($itemIdx + 1) * 10;
                }
                foreach (($item['children'] ?? []) as $childIdx => $child) {
                    if (!isset($child['order'])) {
                        $this->sections[$secKey]['items'][$itemIdx]['children'][$childIdx]['order'] = ($childIdx + 1) * 10;
                    }
                }
            }
        }

        $contributions = AdminNavigationRegistry::getDefaultInstance()->all();
        foreach ($contributions as $navItem) {
            $sectionKey = $navItem->group->value;
            if (!isset($this->sections[$sectionKey])) {
                $this->sections[$sectionKey] = [
                    'key' => $sectionKey,
                    'title' => $navItem->group->label(),
                    'items' => [],
                ];
            }

            $itemArray = $navItem->toSidebarArray();
            if ($navItem->parentKey !== null && $navItem->parentKey !== '' && $this->attachToParent($navItem->parentKey, $itemArray)) {
                continue;
            }

            $this->upsertItem($this->sections[$sectionKey]['items'], $itemArray);
        }

        foreach ($this->sections as $secKey => $section) {
            $this->sortItems($this->sections[$secKey]['items']);
            foreach ($this->sections[$secKey]['items'] as $itemIdx => $item) {
                if (!empty($item['children']) && is_array($item['children'])) {
                    $this->sortItems($this->sections[$secKey]['items'][$itemIdx]['children']);
                    if (($this->sections[$secKey]['items'][$itemIdx]['route'] ?? '') === '') {
                        $this->sections[$secKey]['items'][$itemIdx]['route'] = (string)($this->sections[$secKey]['items'][$itemIdx]['children'][0]['route'] ?? '');
                    }
                }
                if (($this->sections[$secKey]['items'][$itemIdx]['route'] ?? '') === '' && empty($this->sections[$secKey]['items'][$itemIdx]['children'])) {
                    unset($this->sections[$secKey]['items'][$itemIdx]);
                }
            }
            $this->sections[$secKey]['items'] = array_values($this->sections[$secKey]['items']);
        }
    }

    private function attachToParent(string $parentKey, array $childItem): bool
    {
        foreach ($this->sections as $secKey => $section) {
            foreach (($section['items'] ?? []) as $itemIdx => $item) {
                if (($item['key'] ?? '') === $parentKey) {
                    if (!isset($this->sections[$secKey]['items'][$itemIdx]['children']) || !is_array($this->sections[$secKey]['items'][$itemIdx]['children'])) {
                        $this->sections[$secKey]['items'][$itemIdx]['children'] = [];
                    }
                    $this->upsertItem($this->sections[$secKey]['items'][$itemIdx]['children'], $childItem);
                    return true;
                }
            }
        }

        return false;
    }

    private function upsertItem(array &$items, array $newItem): void
    {
        $newKey = (string)($newItem['key'] ?? '');
        foreach ($items as $idx => $existing) {
            if (($existing['key'] ?? '') === $newKey && $newKey !== '') {
                $items[$idx] = $newItem;
                return;
            }
        }

        $items[] = $newItem;
    }

    private function sortItems(array &$items): void
    {
        usort($items, static function (array $left, array $right): int {
            $orderLeft = (int)($left['order'] ?? 100);
            $orderRight = (int)($right['order'] ?? 100);
            if ($orderLeft !== $orderRight) {
                return $orderLeft <=> $orderRight;
            }

            return strcmp((string)($left['key'] ?? ''), (string)($right['key'] ?? ''));
        });
    }
}
