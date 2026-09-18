<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class DividerComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-divider';
    }

    public function getCategory(): string
    {
        return 'layout';
    }

    public function getIcon(): string
    {
        return 'fa-minus';
    }

    public function getDefaultProps(): array
    {
        return [
            'style' => 'solid',
            'color' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'style' => 'select:solid,dashed,dotted',
            'color' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $style = in_array($p['style'] ?? 'solid', ['solid', 'dashed', 'dotted'], true) ? $p['style'] : 'solid';
        $color = (string)($p['color'] ?? '');
        $inlineStyle = $color !== '' ? "border-color: {$this->sanitize($color)};" : '';

        return "<hr class='my-6 border-t border-border' style='border-top-style: {$style}; {$inlineStyle}' />";
    }
}
