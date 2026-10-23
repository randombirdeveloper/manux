<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class FooterComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'footer';
    }

    public function getCategory(): string
    {
        return 'layout';
    }

    public function getIcon(): string
    {
        return 'window-minimize';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_social' => true,
            'show_quick_links' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_social' => 'boolean',
            'show_quick_links' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $renderData = array_merge($slots, [
            'show_social' => (bool)($p['show_social'] ?? true),
            'show_quick_links' => (bool)($p['show_quick_links'] ?? true),
        ]);

        return function_exists('render_partial')
            ? render_partial('footer-content', $renderData)
            : '';
    }
}
