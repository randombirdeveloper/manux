<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class BreadcrumbComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'breadcrumb';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'chevron-right';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_home' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_home' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $showHome = !empty($p['show_home']);

        $breadcrumbs = $slots['breadcrumbs'] ?? [];
        if (empty($breadcrumbs)) {
            $breadcrumbs = [];
            if ($showHome) {
                $breadcrumbs[] = [
                    'label' => (string)__('theme.breadcrumbs.home'),
                    'url' => function_exists('route') ? route('forum.index') : '/',
                    'active' => false,
                ];
            }

            if (isset($slots['category'])) {
                $cat = $slots['category'];
                $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                $catName = is_object($cat) ? (string)($cat->name ?? '') : (string)($cat['name'] ?? '');
                $catSlug = is_object($cat) ? (string)($cat->slug ?? (string)$catId) : (string)($cat['slug'] ?? (string)$catId);
                $catUrl = function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]) : '/category/' . $catSlug;
                $isCatActive = !isset($slots['thread']);
                $breadcrumbs[] = ['label' => $catName, 'url' => $catUrl, 'active' => $isCatActive];
            }

            if (isset($slots['thread'])) {
                $thread = $slots['thread'];
                $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
                $tTitle = is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? '');
                $tUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : '/threads/' . $tId;
                $breadcrumbs[] = ['label' => $tTitle, 'url' => $tUrl, 'active' => true];
            }
        }

        if (empty($breadcrumbs)) {
            return '';
        }

        if (count($breadcrumbs) <= 1 && empty($breadcrumbs[0]['active'])) {
            $breadcrumbs[0]['active'] = true;
        }

        $html = "<nav class='breadcrumb-bar mb-4 w-full' aria-label='" . htmlspecialchars((string)__('theme.breadcrumbs.nav')) . "'>
            <div class='site-container px-0 w-full'>
                <ol class='breadcrumb-list flex items-center flex-wrap gap-2 text-xs text-dark-muted m-0 p-0 list-none'>";

        $total = count($breadcrumbs);
        foreach ($breadcrumbs as $i => $item) {
            $isLast = ($i === $total - 1) || !empty($item['active']);
            $label = $this->sanitize((string)($item['label'] ?? ''));
            $url = $this->sanitize((string)($item['url'] ?? '#'));

            $html .= "<li class='breadcrumb-item flex items-center gap-2 " . ($isLast ? 'text-white font-semibold' : '') . "' " . ($isLast ? "aria-current='page'" : "") . ">";
            if ($i === 0 && $showHome) {
                $html .= "<i class='fa-solid fa-house text-brand-500 text-[11px]'></i>";
            }
            if ($isLast) {
                $html .= "<span>{$label}</span>";
            } else {
                $html .= "<a href='{$url}' class='hover:text-white transition-colors'>{$label}</a>
                    <i class='fa-solid fa-chevron-right text-[9px] text-white/30'></i>";
            }
            $html .= "</li>";
        }

        $html .= "</ol></div></nav>";
        return $html;
    }
}
