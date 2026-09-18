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

        $label = $this->sanitize((string)($p['label'] ?? ''));
        $url = $this->sanitize((string)($p['url'] ?? '#'));
        $icon = (string)($p['icon'] ?? 'fa-arrow-up-right-from-square');
        $desc = $this->sanitize((string)($p['description'] ?? ''));

        $descHtml = $desc !== '' ? "<span class='text-xs text-text-muted block mt-0.5'>{$desc}</span>" : '';

        return "<a href='{$url}' class='group flex items-center justify-between p-3.5 mb-2.5 rounded-xl bg-surface hover:bg-surface-alt border border-border hover:border-primary/40 transition-all text-text-main no-underline shadow-sm'>"
            . "<div class='flex items-center gap-3 min-w-0'>"
            . "<div class='w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center flex-shrink-0 group-hover:bg-primary group-hover:text-white transition-colors'>"
            . "<i class='fa-solid {$this->sanitize($icon)} text-xs'></i>"
            . "</div>"
            . "<div class='min-w-0 truncate'>"
            . "<span class='font-semibold text-sm block truncate group-hover:text-primary transition-colors'>{$label}</span>"
            . "{$descHtml}"
            . "</div>"
            . "</div>"
            . "<i class='fa-solid fa-chevron-right text-xs text-text-muted group-hover:text-primary group-hover:translate-x-0.5 transition-all ml-2'></i>"
            . "</a>";
    }
}
