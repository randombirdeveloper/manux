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

        $variantClass = match ($p['variant'] ?? 'default') {
            'bordered' => 'border-2 border-primary/30 rounded-xl bg-surface/80 p-4 mb-3 shadow-sm',
            'flush' => 'border-b border-border py-3 mb-2 bg-transparent',
            default => 'border border-border rounded-xl bg-surface p-4 mb-3 shadow-sm',
        };

        return $this->renderView('theme.default.block.custom.accordion', [
            'title' => $this->sanitize((string)($p['title'] ?? '')),
            'content' => $this->sanitize((string)($p['content'] ?? '')),
            'isExpanded' => !empty($p['expanded']) && $p['expanded'] !== 'false',
            'variantClass' => $variantClass,
        ]);
    }
}
