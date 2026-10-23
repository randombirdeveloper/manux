<?php

declare(strict_types=1);

namespace App\View\Components;

class FooterComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'footer';
    }

    public function getCategory(): string
    {
        return 'navigation';
    }

    public function getIcon(): string
    {
        return 'layout-footer';
    }

    public function getDefaultProps(): array
    {
        return [
            'copyright' => __('components.footer.copyright'),
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'copyright' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.core.footer', [
            'copyright' => $this->sanitize((string)$p['copyright']),
            'about' => __('components.footer.about'),
            'privacy' => __('components.footer.privacy'),
            'terms' => __('components.footer.terms'),
            'urlAbout' => route('custom_pages.show', ['slug' => 'about']),
            'urlPrivacy' => route('legal.privacy'),
            'urlTerms' => route('legal.terms'),
            'socialHtml' => \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('footer_social'),
            'year' => date('Y'),
        ]);
    }
}
