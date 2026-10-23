<?php

declare(strict_types=1);

namespace App\View\Components;

class SeoMetaComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'seo-meta';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'globe';
    }

    public function getDefaultProps(): array
    {
        return [
            'meta_title' => __('components.hero.title'),
            'meta_description' => __('components.seo.meta_description'),
            'og_type' => 'website',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'meta_title' => 'text',
            'meta_description' => 'textarea',
            'og_type' => 'select:website,article,profile',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $jsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $p['meta_title'],
            'description' => $p['meta_description'],
        ], JSON_UNESCAPED_UNICODE);

        return $this->renderView('theme.default.block.core.seo_meta', [
            'title' => $this->sanitize((string)$p['meta_title']),
            'desc' => $this->sanitize((string)$p['meta_description']),
            'ogType' => $this->sanitize((string)$p['og_type']),
            'jsonLd' => is_string($jsonLd) ? $jsonLd : '{}',
        ]);
    }
}
