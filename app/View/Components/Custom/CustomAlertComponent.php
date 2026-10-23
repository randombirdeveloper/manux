<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomAlertComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-alert';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-circle-exclamation';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.alert_title') : 'Notice',
            'message' => function_exists('__') ? (string)__('custom_components.alert_message') : 'Important message content goes here.',
            'variant' => 'info',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'message' => 'textarea',
            'variant' => 'select:info,success,warning,danger',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $variant = (string)($p['variant'] ?? 'info');
        $colorConfig = match ($variant) {
            'success' => [
                'bg' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300',
                'icon' => 'fa-circle-check text-emerald-400',
            ],
            'warning' => [
                'bg' => 'bg-amber-500/10 border-amber-500/30 text-amber-300',
                'icon' => 'fa-triangle-exclamation text-amber-400',
            ],
            'danger' => [
                'bg' => 'bg-rose-500/10 border-rose-500/30 text-rose-300',
                'icon' => 'fa-circle-xmark text-rose-400',
            ],
            default => [
                'bg' => 'bg-blue-500/10 border-blue-500/30 text-blue-300',
                'icon' => 'fa-circle-info text-blue-400',
            ],
        };

        return $this->renderView('theme.default.block.custom.alert', [
            'title' => $this->sanitize((string)($p['title'] ?? '')),
            'message' => $this->sanitize((string)($p['message'] ?? '')),
            'bgClass' => $colorConfig['bg'],
            'iconClass' => $colorConfig['icon'],
        ]);
    }
}
