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

        $style = in_array($p['style'] ?? 'solid', ['solid', 'dashed', 'dotted'], true) ? (string)$p['style'] : 'solid';
        $borderStyleClass = match ($style) {
            'dashed' => 'border-dashed',
            'dotted' => 'border-dotted',
            default => 'border-solid',
        };
        $color = (string)($p['color'] ?? '');

        return $this->renderView('theme.default.block.custom.divider', [
            'borderStyleClass' => $borderStyleClass,
            'colorAttr' => $color !== '' ? " data-border-color='{$this->sanitize($color)}'" : '',
        ]);
    }
}
