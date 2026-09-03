<?php

declare(strict_types=1);

namespace App\Table\BulkAction;

final class BulkActionRegistry
{
    private array $actions = [];

    public function register(string $key, string $label, string $icon = '', string $color = 'brand', bool $confirm = false): void
    {
        $this->actions[$key] = [
            'key' => $key,
            'label' => $label,
            'icon' => $icon,
            'color' => $color,
            'confirm' => $confirm,
        ];
    }

    public function get(string $key): ?array
    {
        return $this->actions[$key] ?? null;
    }

    public function all(): array
    {
        return array_values($this->actions);
    }
}
