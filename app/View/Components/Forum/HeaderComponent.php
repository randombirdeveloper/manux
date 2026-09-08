<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class HeaderComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'header';
    }

    public function getCategory(): string
    {
        return 'layout';
    }

    public function getIcon(): string
    {
        return 'window-maximize';
    }

    public function getDefaultProps(): array
    {
        return [
            'header_type' => 'classic',
            'sticky' => true,
            'search' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'header_type' => 'select:classic,compact,minimal',
            'sticky' => 'boolean',
            'search' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $stickyClass = !empty($p['sticky']) ? 'sticky top-0 z-50' : 'relative z-20';

        ob_start();
        if (function_exists('load_partial')) {
            load_partial('header-nav', $slots);
            load_partial('mini-header', $slots);
            load_partial('header-mobile-menu', $slots);
        }
        $innerHtml = (string)ob_get_clean();

        $skipText = (string)__('theme.skip_to_content');

        return "<a href='#main-content' class='sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-brand-600 focus:text-white focus:rounded-lg focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-white'>
            " . htmlspecialchars($skipText) . "
        </a>
        <header class='site-header navbar header-navbar w-full bg-dark-surface/95 backdrop-blur-md border-b border-white/10 {$stickyClass} transition-all duration-200' id='site-header'>
            {$innerHtml}
        </header>";
    }
}
