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

        $label = $this->sanitize((string)($p['label'] ?? ''));
        $url = $this->sanitize((string)($p['url'] ?? '#'));
        $icon = (string)($p['icon'] ?? '');
        $target = ($p['target'] ?? 'self') === 'blank' ? " target='_blank' rel='noopener noreferrer'" : '';

        $variantClass = match ($p['variant'] ?? 'primary') {
            'secondary' => 'btn btn--secondary',
            'outline' => 'btn btn--outline',
            'ghost' => 'btn btn--ghost',
            default => 'btn btn--primary',
        };

        $iconHtml = $icon !== '' ? "<i class='fa-solid {$this->sanitize($icon)} mr-2 text-xs'></i>" : '';

        return "<div class='my-3 inline-block'><a href='{$url}' class='{$variantClass}'{$target}>{$iconHtml}<span>{$label}</span></a></div>";
    }
}
