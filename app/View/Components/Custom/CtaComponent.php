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
        $title = $this->sanitize((string)($p['title'] ?? ''));
        $subtitle = $this->sanitize((string)($p['subtitle'] ?? ''));
        $btnLabel = $this->sanitize((string)($p['button_label'] ?? ''));
        $btnUrl = $this->sanitize((string)($p['button_url'] ?? ''));

        return "<div class='p-8 mb-4 rounded-2xl bg-gradient-to-r from-primary/20 via-surface-elevated to-surface border border-primary/30 text-center relative overflow-hidden shadow-lg'>"
            . "<h3 class='text-xl sm:text-2xl font-black font-heading mb-2 text-white'>{$title}</h3>"
            . "<p class='text-sm text-text-secondary max-w-xl mx-auto mb-5 leading-relaxed'>{$subtitle}</p>"
            . "<a href='{$btnUrl}' class='btn btn--primary px-6 py-2.5 rounded-xl font-bold shadow-md inline-flex items-center gap-2'>"
            . "<span>{$btnLabel}</span>"
            . "<i class='fa-solid fa-arrow-right text-xs'></i>"
            . "</a>"
            . "</div>";
    }
}
