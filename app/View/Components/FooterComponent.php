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

        $copyright = $this->sanitize($p['copyright']);
        $about = __('components.footer.about');
        $privacy = __('components.footer.privacy');
        $terms = __('components.footer.terms');

        $urlAbout = function_exists('route') ? route('custom_pages.show', ['slug' => 'about']) : url('/about');
        $urlPrivacy = function_exists('route') ? route('custom_pages.show', ['slug' => 'privacy']) : url('/privacy');
        $urlTerms = function_exists('route') ? route('custom_pages.show', ['slug' => 'terms']) : url('/terms');

        $socialHtml = \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('footer_social');

        return "<footer class='card p-6 mt-8 text-center text-sm text-muted'>
            {$socialHtml}
            <div class='flex justify--center gap--lg mb-4'>
                <a href='{$urlAbout}' class='text-muted'>{$about}</a>
                <a href='{$urlPrivacy}' class='text-muted'>{$privacy}</a>
                <a href='{$urlTerms}' class='text-muted'>{$terms}</a>
            </div>
            <p class='mb-0'>&copy; " . date('Y') . " {$copyright}</p>
        </footer>";
    }
}

