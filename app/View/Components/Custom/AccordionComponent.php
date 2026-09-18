<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class AccordionComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-accordion';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-bars-staggered';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.accordion_title') : 'Accordion Title',
            'content' => function_exists('__') ? (string)__('custom_components.accordion_content') : 'Accordion content text.',
            'expanded' => false,
            'variant' => 'default',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'content' => 'textarea',
            'expanded' => 'toggle',
            'variant' => 'select:default,bordered,flush',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize((string)($p['title'] ?? ''));
        $content = $this->sanitize((string)($p['content'] ?? ''));
        $isExpanded = !empty($p['expanded']) && $p['expanded'] !== 'false';

        $variantClass = match ($p['variant'] ?? 'default') {
            'bordered' => 'border-2 border-primary/30 rounded-xl bg-surface/80 p-4 mb-3 shadow-sm',
            'flush' => 'border-b border-border py-3 mb-2 bg-transparent',
            default => 'border border-border rounded-xl bg-surface p-4 mb-3 shadow-sm',
        };

        $openAttr = $isExpanded ? ' open' : '';

        return "<details class='group {$variantClass}'{$openAttr}>"
            . "<summary class='flex items-center justify-between cursor-pointer list-none font-semibold text-text-main select-none'>"
            . "<span>{$title}</span>"
            . "<i class='fa-solid fa-chevron-down text-xs text-text-muted transition-transform duration-200 group-open:rotate-180'></i>"
            . "</summary>"
            . "<div class='mt-3 text-sm text-text-muted leading-relaxed pt-2 border-t border-border/50'>{$content}</div>"
            . "</details>";
    }
}
