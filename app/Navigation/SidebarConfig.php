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
