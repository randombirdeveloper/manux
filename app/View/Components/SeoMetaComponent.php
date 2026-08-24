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

        $title = $this->sanitize($p['meta_title']);
        $desc = $this->sanitize($p['meta_description']);
        $ogType = $this->sanitize($p['og_type']);

        $jsonLd = json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $p['meta_title'],
            'description' => $p['meta_description'],
        ], JSON_UNESCAPED_UNICODE);

        return "<!-- SEO Meta Component -->
        <meta name='description' content='{$desc}'>
        <meta property='og:title' content='{$title}'>
        <meta property='og:description' content='{$desc}'>
        <meta property='og:type' content='{$ogType}'>
        <script type='application/ld+json'>{$jsonLd}</script>";
    }
}

