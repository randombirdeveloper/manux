<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\Security\XssFilter;
use App\View\Components\AbstractComponent;

class CustomTextComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-text';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-align-left';
    }

    public function getDefaultProps(): array
    {
        return [
            'content' => function_exists('__') ? (string)__('custom_components.text_content') : 'Custom text block.',
            'align' => 'left',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'content' => 'wysiwyg',
            'align' => 'select:left,center,right',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $alignClass = match ($p['align'] ?? 'left') {
            'center' => 'text-center',
            'right' => 'text-right',
            default => 'text-left',
        };

        return $this->renderView('theme.default.block.custom.text', [
            'alignClass' => $alignClass,
            'content' => XssFilter::sanitize((string)($p['content'] ?? '')),
        ]);
    }
}
