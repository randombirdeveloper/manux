<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class ProgressComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-progress';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-bars-progress';
    }

    public function getDefaultProps(): array
    {
        return [
            'label' => function_exists('__') ? (string)__('custom_components.progress_label') : 'Community Goal',
            'percent' => 65,
            'variant' => 'primary',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'label' => 'text',
            'percent' => 'text',
            'variant' => 'select:primary,success,warning,danger',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $percent = max(0, min(100, (int)($p['percent'] ?? 0)));
        $variant = (string)($p['variant'] ?? 'primary');

        $barClass = match ($variant) {
            'success' => 'bg-emerald-500',
            'warning' => 'bg-amber-500',
            'danger' => 'bg-rose-500',
            default => 'bg-primary',
        };

        return $this->renderView('theme.default.block.custom.progress', [
            'label' => $this->sanitize((string)($p['label'] ?? '')),
            'percent' => $percent,
            'barClass' => $barClass,
        ]);
    }
}
