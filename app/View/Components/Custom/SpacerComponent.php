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

        $h = match ($p['height'] ?? 'md') {
            'sm' => '16px',
            'lg' => '48px',
            'xl' => '64px',
            default => '32px',
        };

        return "<div class='w-full' style='height: {$h};' aria-hidden='true'></div>";
    }
}
