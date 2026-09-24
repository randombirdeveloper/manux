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
        $headerType = in_array((string)($p['header_type'] ?? 'classic'), ['classic', 'compact', 'minimal'], true)
            ? (string)$p['header_type']
            : 'classic';
        $headerTypeClass = "site-header--{$headerType}";
        $showSearch = !empty($p['search']);

        $currentUri = (string)($slots['currentUri'] ?? ($_SERVER['REQUEST_URI'] ?? '/'));
        $currentUserId = current_user_id() ?? 0;
        $currentUserAvatar = \App\Http\Helpers\WebAuthHelper::getUserAvatar($currentUserId);

        $renderSlots = array_merge([
            'currentUri' => $currentUri,
            'currentUserId' => $currentUserId,
            'currentUsername' => (string)($_SESSION['username'] ?? ''),
            'currentUserAvatar' => $currentUserAvatar,
            'userInitials' => mb_strtoupper(mb_substr((string)($_SESSION['username'] ?? 'M'), 0, 2, 'UTF-8'), 'UTF-8'),
        ], $slots, [
            'header_type' => $headerType,
            'header_show_search' => $showSearch,
        ]);

        ob_start();
        try {
            if (function_exists('load_partial')) {
                load_partial('header-nav', $renderSlots);
                if ($headerType !== 'minimal') {
                    load_partial('mini-header', $renderSlots);
                }
                load_partial('header-mobile-menu', $renderSlots);
            }
            $innerHtml = (string)ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        $skipText = (string)__('theme.skip_to_content');

        return "<a href='#main-content' class='sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-brand-600 focus:text-white focus:rounded-lg focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-white'>
            " . sanitize($skipText) . "
        </a>
        <header class='site-header navbar header-navbar w-full bg-dark-surface/95 backdrop-blur-md border-b border-white/10 {$stickyClass} {$headerTypeClass} transition-all duration-200' id='site-header' data-header-type='{$headerType}' data-search-enabled='" . ($showSearch ? 'true' : 'false') . "'>
            {$innerHtml}
        </header>";
    }
}
