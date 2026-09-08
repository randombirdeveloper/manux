<?php

declare(strict_types=1);

namespace App\View\Components;

class HeroComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'hero';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'star';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => __('components.hero.title'),
            'subtitle' => __('components.hero.subtitle'),
            'cta_primary_text' => __('components.hero.cta_primary'),
            'cta_primary_url' => '/threads',
            'cta_secondary_text' => __('components.hero.cta_secondary'),
            'cta_secondary_url' => '/register',
            'align' => 'center',
            'background' => 'gradient',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'subtitle' => 'textarea',
            'cta_primary_text' => 'text',
            'cta_primary_url' => 'text',
            'cta_secondary_text' => 'text',
            'cta_secondary_url' => 'text',
            'align' => 'select:left,center,right',
            'background' => 'select:solid,gradient,glass',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize($p['title']);
        $subtitle = $this->sanitize($p['subtitle']);
        $primaryText = $this->sanitize($p['cta_primary_text']);
        $primaryUrl = url($p['cta_primary_url']);
        $secondaryText = $this->sanitize($p['cta_secondary_text']);
        $secondaryUrl = url($p['cta_secondary_url']);

        $justifyClass = match ($p['align'] ?? 'center') {
            'left' => 'justify-start',
            'right' => 'justify-end',
            default => 'justify-center',
        };
        $textClass = match ($p['align'] ?? 'center') {
            'left' => 'text-left',
            'right' => 'text-right',
            default => 'text-center',
        };

        return "<div class='card card--glass bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl {$textClass} p-8 sm:p-12 mb-6 shadow-xl'>
            <h1 class='text-3xl sm:text-4xl font-extrabold text-white mb-3 tracking-tight'>{$title}</h1>
            <p class='text-base sm:text-lg text-dark-muted mb-8 max-w-2xl mx-auto leading-relaxed'>{$subtitle}</p>
            <div class='flex flex-wrap gap-4 {$justifyClass}'>
                <a href='{$primaryUrl}' class='btn btn--primary inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-brand-600 hover:bg-brand-500 text-white font-semibold text-sm shadow-lg shadow-brand-600/25 transition-all duration-150'>{$primaryText}</a>
                <a href='{$secondaryUrl}' class='btn btn--ghost inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-white font-semibold text-sm border border-white/10 transition-all duration-150'>{$secondaryText}</a>
            </div>
        </div>";
    }
}

