<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomLinkComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-link';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-link';
    }

    public function getDefaultProps(): array
    {
        return [
            'label' => function_exists('__') ? (string)__('custom_components.link_label') : 'Link Title',
            'url' => '#',
            'icon' => 'fa-arrow-up-right-from-square',
            'description' => function_exists('__') ? (string)__('custom_components.link_description') : 'Click to navigate to the link.',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'label' => 'text',
            'url' => 'text',
            'icon' => 'text',
            'description' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.custom.link', [
            'label' => $this->sanitize((string)($p['label'] ?? '')),
            'url' => $this->sanitizeUrl((string)($p['url'] ?? '#')),
            'icon' => $this->sanitize((string)($p['icon'] ?? 'fa-arrow-up-right-from-square')),
            'desc' => $this->sanitize((string)($p['description'] ?? '')),
        ]);
    }
}
