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
        $badge = !empty($p['badge']) ? "<span class='badge badge--primary mb-2'>{$this->sanitize($p['badge'])}</span>" : '';
        $variantClass = $p['variant'] === 'glass' ? 'card--glass' : ($p['variant'] === 'hoverable' ? 'card--hoverable' : '');

        return "<div class='card {$variantClass} mb-4'>
            {$badge}
            <h3 class='text-xl mb-2'>{$title}</h3>
            <p class='text-muted mb-0'>{$content}</p>
        </div>";
    }
}

