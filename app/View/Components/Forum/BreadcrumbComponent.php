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
                    'url' => route('forum.index'),
                    'active' => false,
                ];
            }

            if (isset($slots['category'])) {
                $cat = $slots['category'];
                $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                $parentId = is_object($cat) ? (int)($cat->parent_id ?? 0) : (int)($cat['parent_id'] ?? 0);
                if ($parentId > 0 && function_exists('app') && app()->has(\App\Domain\Repositories\CategoryRepositoryInterface::class)) {
                    $parentCat = app(\App\Domain\Repositories\CategoryRepositoryInterface::class)->find($parentId);
                    if ($parentCat !== null) {
                        $pRaw = is_object($parentCat) ? ($parentCat->name ?? '') : ($parentCat['name'] ?? '');
                        $pName = localized_value($pRaw);
                        $pSlug = is_object($parentCat) ? (string)($parentCat->slug ?? (string)$parentId) : (string)($parentCat['slug'] ?? (string)$parentId);
                        $pUrl = route('categories.show', ['slug' => $pSlug, 'id' => (string)$parentId]);
                        $breadcrumbs[] = ['label' => $pName, 'url' => $pUrl, 'active' => false];
                    }
                }
                $catRaw = is_object($cat) ? ($cat->name ?? '') : ($cat['name'] ?? '');
                $catName = localized_value($catRaw);
                $catSlug = is_object($cat) ? (string)($cat->slug ?? (string)$catId) : (string)($cat['slug'] ?? (string)$catId);
                $catUrl = route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]);
                $isCatActive = !isset($slots['thread']);
                $breadcrumbs[] = ['label' => $catName, 'url' => $catUrl, 'active' => $isCatActive];
            }

            if (isset($slots['thread'])) {
                $thread = $slots['thread'];
                $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
                $tTitle = localized_value(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? ''));
                $tUrl = thread_url($thread);
                $breadcrumbs[] = ['label' => $tTitle, 'url' => $tUrl, 'active' => true];
            }

            if (!isset($slots['category']) && !isset($slots['thread'])) {
                $isDiscussion = isset($slots['threads']) || (isset($slots['title']) && !empty($slots['title']));
                if ($isDiscussion) {
                    $discLabel = !empty($slots['title']) ? (string)$slots['title'] : (string)__('theme.discussions.title');
                    $breadcrumbs[] = [
                        'label' => $discLabel,
                        'url' => route('threads.index'),
                        'active' => true,
                    ];
                }
            }
        }

        if (empty($breadcrumbs)) {
            return '';
        }

        if (count($breadcrumbs) <= 1 && empty($breadcrumbs[0]['active'])) {
            $breadcrumbs[0]['active'] = true;
        }

        $html = "<nav class='breadcrumb-bar w-full' aria-label='" . sanitize((string)__('theme.breadcrumbs.nav')) . "'>
            <ol class='breadcrumb-list' itemscope itemtype='https://schema.org/BreadcrumbList'>";

        $total = count($breadcrumbs);
        foreach ($breadcrumbs as $i => $item) {
            $isLast = ($i === $total - 1) || !empty($item['active']);
            $label = $this->sanitize((string)($item['label'] ?? ''));
            $url = $this->sanitize((string)($item['url'] ?? '#'));
            $pos = $i + 1;

            $isThreadItem = isset($slots['thread']) && $isLast;
            $threadClass = $isThreadItem ? ' breadcrumb-item--thread' : '';
            $activeClass = $isLast ? ' breadcrumb-item--active' : '';
            $ariaCurrent = $isLast ? " aria-current='page'" : '';

            $html .= "<li class='breadcrumb-item{$activeClass}{$threadClass}'{$ariaCurrent} itemprop='itemListElement' itemscope itemtype='https://schema.org/ListItem'>";
            if ($isLast) {
                if ($i === 0 && $showHome) {
                    $html .= "<i class='fa-solid fa-house breadcrumb-item__icon mr-1' aria-hidden='true'></i>";
                }
                $html .= "<span itemprop='name'>{$label}</span>";
            } else {
                $html .= "<a itemprop='item' href='{$url}'>";
                if ($i === 0 && $showHome) {
                    $html .= "<i class='fa-solid fa-house breadcrumb-item__icon mr-1' aria-hidden='true'></i>";
                }
                $html .= "<span itemprop='name'>{$label}</span></a>";
            }
            $html .= "<meta itemprop='position' content='{$pos}' />";
            $html .= "</li>";

            if (!$isLast) {
                $html .= "<li class='breadcrumb-separator' aria-hidden='true'><i class='fa-solid fa-chevron-right'></i></li>";
            }
        }

        $html .= "</ol></nav>";
        return $html;
    }
}
