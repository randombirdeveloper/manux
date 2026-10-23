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

        $innerHtml = '';
        if (function_exists('render_partial')) {
            $innerHtml .= render_partial('header-nav', $renderSlots);
            if ($headerType !== 'minimal') {
                $innerHtml .= render_partial('mini-header', $renderSlots);
            }
            $innerHtml .= render_partial('header-mobile-menu', $renderSlots);
        }

        return $this->renderView('theme.default.block.forum.header', [
            'skip_text' => (string)__('theme.skip_to_content'),
            'sticky_class' => $stickyClass,
            'header_type_class' => $headerTypeClass,
            'header_type' => $headerType,
            'show_search' => $showSearch,
            'inner_html' => $innerHtml,
        ]);
    }
}
