<?php

declare(strict_types=1);

namespace App\View\Components;

class CardComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'card';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'square';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => __('components.card.title'),
            'content' => __('components.card.content'),
            'badge' => '',
            'variant' => 'default',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'content' => 'textarea',
            'badge' => 'text',
            'variant' => 'select:default,hoverable,glass',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $variantClass = match ($p['variant'] ?? 'default') {
            'glass' => 'bg-dark-surface/60 backdrop-blur-md border border-white/10 shadow-xl',
            'hoverable' => 'bg-dark-surface/80 hover:bg-dark-surface border border-white/10 hover:border-brand-500/30 transition-all shadow-lg hover:shadow-xl',
            default => 'bg-dark-surface/90 border border-white/10 shadow-md',
        };

        return $this->renderView('theme.default.block.core.card', [
            'title' => $this->sanitize((string)$p['title']),
            'content' => $this->sanitize((string)$p['content']),
            'badge' => !empty($p['badge']) ? $this->sanitize((string)$p['badge']) : '',
            'variantClass' => $variantClass,
        ]);
    }
}
