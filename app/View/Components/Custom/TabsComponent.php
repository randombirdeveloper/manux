<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class TabsComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-tabs';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-folder';
    }

    public function getDefaultProps(): array
    {
        return [
            'tab1_title' => function_exists('__') ? (string)__('custom_components.tab1_title') : 'Overview',
            'tab1_content' => function_exists('__') ? (string)__('custom_components.tab1_content') : 'First tab content details here.',
            'tab2_title' => function_exists('__') ? (string)__('custom_components.tab2_title') : 'Guidelines',
            'tab2_content' => function_exists('__') ? (string)__('custom_components.tab2_content') : 'Second tab content details here.',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'tab1_title' => 'text',
            'tab1_content' => 'textarea',
            'tab2_title' => 'text',
            'tab2_content' => 'textarea',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.custom.tabs', [
            't1Title' => $this->sanitize((string)($p['tab1_title'] ?? 'Tab 1')),
            't1Content' => $this->sanitize((string)($p['tab1_content'] ?? '')),
            't2Title' => $this->sanitize((string)($p['tab2_title'] ?? 'Tab 2')),
            't2Content' => $this->sanitize((string)($p['tab2_content'] ?? '')),
        ]);
    }
}
