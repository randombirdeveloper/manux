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
        $primaryUrl = $this->sanitize($p['cta_primary_url']);
        $secondaryText = $this->sanitize($p['cta_secondary_text']);
        $secondaryUrl = $this->sanitize($p['cta_secondary_url']);

        return "<div class='card card--glass text-{$p['align']} p-8 mb-6 animate--slide-up'>
            <h1 class='text-4xl text-primary mb-2'>{$title}</h1>
            <p class='text-lg text-muted mb-6'>{$subtitle}</p>
            <div class='flex gap--md justify--{$p['align']}'>
                <a href='{$primaryUrl}' class='btn btn--primary btn--lg'>{$primaryText}</a>
                <a href='{$secondaryUrl}' class='btn btn--ghost btn--lg'>{$secondaryText}</a>
            </div>
        </div>";
    }
}

