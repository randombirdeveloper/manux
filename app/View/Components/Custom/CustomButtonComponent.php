<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CustomButtonComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-button';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-hand-pointer';
    }

    public function getDefaultProps(): array
    {
        return [
            'label' => function_exists('__') ? (string)__('custom_components.button_label') : 'Click Here',
            'url' => '#',
            'variant' => 'primary',
            'icon' => 'fa-arrow-right',
            'target' => 'self',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'label' => 'text',
            'url' => 'text',
            'variant' => 'select:primary,secondary,outline,ghost',
            'icon' => 'text',
            'target' => 'select:self,blank',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $icon = (string)($p['icon'] ?? '');
        $variantClass = match ($p['variant'] ?? 'primary') {
            'secondary' => 'btn btn--secondary',
            'outline' => 'btn btn--outline',
            'ghost' => 'btn btn--ghost',
            default => 'btn btn--primary',
        };

        return $this->renderView('theme.default.block.custom.button', [
            'label' => $this->sanitize((string)($p['label'] ?? '')),
            'url' => $this->sanitizeUrl((string)($p['url'] ?? '#')),
            'icon' => $icon !== '' ? $this->sanitize($icon) : '',
            'isBlank' => ($p['target'] ?? 'self') === 'blank',
            'variantClass' => $variantClass,
        ]);
    }
}
