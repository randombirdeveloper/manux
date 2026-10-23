<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CtaComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-cta';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-bullhorn';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.cta_title') : 'Join Our Thriving Community',
            'subtitle' => function_exists('__') ? (string)__('custom_components.cta_subtitle') : 'Sign up today and start participating in discussions.',
            'button_label' => function_exists('__') ? (string)__('custom_components.cta_button') : 'Get Started Free',
            'button_url' => function_exists('route') ? (string)route('register') : '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'subtitle' => 'textarea',
            'button_label' => 'text',
            'button_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.custom.cta', [
            'title' => $this->sanitize((string)($p['title'] ?? '')),
            'subtitle' => $this->sanitize((string)($p['subtitle'] ?? '')),
            'btnLabel' => $this->sanitize((string)($p['button_label'] ?? '')),
            'btnUrl' => $this->sanitize((string)($p['button_url'] ?? '')),
        ]);
    }
}
