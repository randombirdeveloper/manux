<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class SpacerComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-spacer';
    }

    public function getCategory(): string
    {
        return 'layout';
    }

    public function getIcon(): string
    {
        return 'fa-arrows-up-down';
    }

    public function getDefaultProps(): array
    {
        return [
            'height' => 'md',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'height' => 'select:sm,md,lg,xl',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        [$heightClass, $heightPx] = match ($p['height'] ?? 'md') {
            'sm' => ['h-4', '16px'],
            'lg' => ['h-12', '48px'],
            'xl' => ['h-16', '64px'],
            default => ['h-8', '32px'],
        };

        return $this->renderView('theme.default.block.custom.spacer', [
            'heightClass' => $heightClass,
            'heightPx' => $heightPx,
        ]);
    }
}
