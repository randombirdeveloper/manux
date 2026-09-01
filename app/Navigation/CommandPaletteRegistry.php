<?php

declare(strict_types=1);

namespace App\Navigation;

class CommandPaletteRegistry implements CommandPaletteRegistryInterface
{
    private array $commands = [];

    public function registerCommand(string $id, string $title, string $url, ?string $shortcut = null, ?string $icon = null): void
    {
        $this->commands[$id] = [
            'id' => $id,
            'title' => $title,
            'url' => $url,
            'shortcut' => $shortcut,
            'icon' => $icon ?? 'fa-link',
        ];
    }

    public function getCommands(): array
    {
        return array_values($this->commands);
    }

    public function searchCommands(string $query): array
    {
        $q = mb_strtolower(trim($query));
        if ($q === '') {
            return $this->getCommands();
        }

        $results = [];
        foreach ($this->commands as $cmd) {
            if (mb_stripos($cmd['title'], $q) !== false || mb_stripos($cmd['id'], $q) !== false) {
                $results[] = $cmd;
            }
        }

        return $results;
    }
}
