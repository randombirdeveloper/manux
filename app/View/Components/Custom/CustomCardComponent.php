<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomCardComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-card';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-id-card';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.card_title') : 'Custom Card',
            'content' => function_exists('__') ? (string)__('custom_components.card_content') : 'Custom card content text.',
            'image_url' => '',
            'badge' => function_exists('__') ? (string)__('custom_components.card_badge') : '',
            'variant' => 'default',
            'link_url' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'content' => 'textarea',
            'image_url' => 'text',
            'badge' => 'text',
            'variant' => 'select:default,hoverable,glass',
            'link_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize((string)($p['title'] ?? ''));
        $content = $this->sanitize((string)($p['content'] ?? ''));
        $imageUrl = filter_var((string)($p['image_url'] ?? ''), FILTER_VALIDATE_URL) ? (string)$p['image_url'] : '';
        $badge = $this->sanitize((string)($p['badge'] ?? ''));
        $linkUrl = filter_var((string)($p['link_url'] ?? ''), FILTER_VALIDATE_URL) ? (string)$p['link_url'] : '';

        $variantClass = match ($p['variant'] ?? 'default') {
            'glass' => 'bg-surface/60 backdrop-blur-md border border-white/10 shadow-xl text-text-main',
            'hoverable' => 'bg-surface/90 hover:bg-surface border border-border hover:border-primary/50 transition-all shadow-md hover:shadow-xl text-text-main',
            default => 'bg-surface border border-border shadow-sm text-text-main',
        };

        $imageHtml = $imageUrl !== ''
            ? "<div class='w-full h-44 overflow-hidden rounded-t-xl mb-4 bg-surface-alt'><img src='{$this->sanitize($imageUrl)}' alt='{$title}' class='w-full h-full object-cover' loading='lazy' decoding='async' /></div>"
            : '';

        $badgeHtml = $badge !== ''
            ? "<span class='inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20 mb-3'>{$badge}</span>"
            : '';

        $bodyHtml = "<div class='p-5'>{$badgeHtml}<h3 class='text-lg font-bold mb-2 text-text-main'>{$title}</h3><p class='text-sm text-text-muted leading-relaxed mb-0'>{$content}</p></div>";

        if ($linkUrl !== '') {
            return "<a href='{$this->sanitize($linkUrl)}' class='block rounded-xl overflow-hidden mb-4 no-underline {$variantClass}'>{$imageHtml}{$bodyHtml}</a>";
        }

        return "<div class='rounded-xl overflow-hidden mb-4 {$variantClass}'>{$imageHtml}{$bodyHtml}</div>";
    }
}
