<?php

declare(strict_types=1);

namespace App\Navigation;

interface CommandPaletteRegistryInterface
{
    public function registerCommand(string $id, string $title, string $url, ?string $shortcut = null, ?string $icon = null): void;
    public function getCommands(): array;
    public function searchCommands(string $query): array;
}
