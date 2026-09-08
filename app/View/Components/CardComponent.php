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

        $title = $this->sanitize($p['title']);
        $content = $this->sanitize($p['content']);
        $badge = !empty($p['badge']) ? "<span class='inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-600/10 text-brand-500 border border-brand-500/20 mb-3'>{$this->sanitize($p['badge'])}</span>" : '';
        $variantClass = match ($p['variant'] ?? 'default') {
            'glass' => 'bg-dark-surface/60 backdrop-blur-md border border-white/10 shadow-xl',
            'hoverable' => 'bg-dark-surface/80 hover:bg-dark-surface border border-white/10 hover:border-brand-500/30 transition-all shadow-lg hover:shadow-xl',
            default => 'bg-dark-surface/90 border border-white/10 shadow-md',
        };

        return "<div class='rounded-2xl p-6 mb-4 {$variantClass}'>
            {$badge}
            <h3 class='text-xl font-bold text-white mb-2'>{$title}</h3>
            <p class='text-sm text-dark-muted mb-0 leading-relaxed'>{$content}</p>
        </div>";
    }
}

