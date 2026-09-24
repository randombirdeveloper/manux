<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class CategoryListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'category-list';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'folder-tree';
    }

    public function getDefaultProps(): array
    {
        return [
            'scope' => 'all',
            'show_subcategories' => true,
            'show_icons' => true,
            'title' => '',
            'layout' => 'grid',
            'columns' => 2,
            'limit' => 6,
            'manual_order' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'scope' => 'select:all,root,subcategories',
            'show_subcategories' => 'boolean',
            'show_icons' => 'boolean',
            'title' => 'text',
            'layout' => 'select:grid,list',
            'columns' => 'select:1,2,3',
            'limit' => 'number',
            'manual_order' => 'sortable-list',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('cl_', false)));
        $bodyId = "categories-section-body-{$widgetId}";

        $defaultTitle = (string)__('components.navbar.categories');
        $title = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $defaultTitle;
        $showSub = !empty($p['show_subcategories']);
        $showIcons = !empty($p['show_icons']);

        $scope = (string)($p['scope'] ?? 'all');
        $curCatId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;

        if (array_key_exists('categories', $slots)) {
            $categories = is_array($slots['categories']) ? $slots['categories'] : [];
        } else {
            $provider = new \App\View\DataBinding\CategoryDataProvider();
            $categories = $provider->getData([
                'scope' => $scope,
                'current_category_id' => $curCatId,
            ]);
        }

        if (empty($categories) && $scope === 'subcategories') {
            return '';
        }

        $parentCategories = [];
        $subCategoriesMap = [];

        foreach ($categories as $cat) {
            $parentId = $cat->parent_id ?? null;
            if ($parentId === null || $parentId === 0 || $scope === 'subcategories') {
                $parentCategories[] = $cat;
            } else {
                $subCategoriesMap[$parentId][] = $cat;
            }
        }

        if (empty($parentCategories)) {
            $parentCategories = $categories;
        }

        $manualOrder = (array)($p['manual_order'] ?? []);
        if (!empty($manualOrder)) {
            $orderMap = array_flip(array_map('intval', $manualOrder));
            usort($parentCategories, static function ($a, $b) use ($orderMap): int {
                $posA = $orderMap[(int)($a->id ?? 0)] ?? 999999;
                $posB = $orderMap[(int)($b->id ?? 0)] ?? 999999;
                return $posA <=> $posB;
            });
        }

        $catsCount = count($parentCategories);
        $catsCountBadge = $catsCount === 1
            ? (string)__('components.category_list.count_single', ['count' => (string)$catsCount])
            : (string)__('components.category_list.count_multiple', ['count' => (string)$catsCount]);

        $layoutMode = (string)($p['layout'] ?? 'grid');
        $cols = (int)($p['columns'] ?? ($layoutMode === 'list' ? 1 : 2));
        $isGrid = $cols !== 1 && $layoutMode !== 'list';

        $gridColsClass = match ($cols) {
            1 => 'category-grid category-grid--cols-1 category-grid--list',
            3 => 'category-grid category-grid--cols-3',
            default => 'category-grid category-grid--cols-2',
        };
        if (!$isGrid && !str_contains($gridColsClass, 'category-grid--list')) {
            $gridColsClass .= ' category-grid--list';
        }

        $viewModeLabel = (string)__('components.category_list.view_mode');
        $viewGridLabel = (string)__('components.category_list.view_grid');
        $viewListLabel = (string)__('components.category_list.view_list');
        $gridActive = $isGrid ? ' view-mode-btn--active' : '';
        $listActive = !$isGrid ? ' view-mode-btn--active' : '';
        $isGridStr = $isGrid ? 'true' : 'false';
        $isListStr = !$isGrid ? 'true' : 'false';
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $contextKey = $curCatId > 0 ? "cat_{$curCatId}" : 'home';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";
        $allCategoriesUrl = route('categories.index');
        $viewAllLabel = (string)__('theme.header.view_all');

        $limit = isset($p['limit']) ? (int)$p['limit'] : 6;
        $hasMoreCategories = $limit > 0 && count($parentCategories) > $limit;
        $displayedCategories = ($limit > 0 && count($parentCategories) > $limit)
            ? array_slice($parentCategories, 0, $limit)
            : $parentCategories;

        $html = "<section class='panel category-section forum-card category-block' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-folder-tree'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <div class='view-mode-switcher' role='group' aria-label='{$viewModeLabel}'>
                        <button type='button' class='view-mode-btn{$gridActive}' data-category-view='grid' data-target='#{$bodyId}' aria-pressed='{$isGridStr}' aria-label='{$viewGridLabel}'>
                            <i class='fa-solid fa-table-cells-large'></i>
                        </button>
                        <button type='button' class='view-mode-btn{$listActive}' data-category-view='list' data-target='#{$bodyId}' aria-pressed='{$isListStr}' aria-label='{$viewListLabel}'>
                            <i class='fa-solid fa-bars'></i>
                        </button>
                    </div>
                    <span class='badge badge--secondary'>{$catsCountBadge}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='{$gridColsClass}'>";

        $threadRepo = null;
        if (function_exists('app') && app()->has(\App\Domain\Repositories\ThreadRepositoryInterface::class)) {
            $threadRepo = app(\App\Domain\Repositories\ThreadRepositoryInterface::class);
        }

        foreach ($displayedCategories as $cat) {
            $catId = (int)($cat->id ?? 0);
            $name = $this->sanitize(localized_value($cat->name ?? ''));
            $catSlug = $this->sanitize((string)($cat->slug ?? $catId));
            if ($catSlug === '') {
                $catSlug = (string)$catId;
            }
            $desc = $this->sanitize(localized_value($cat->description ?? ''));
            $rawIcon = (string)($cat->icon ?? 'fa-folder');
            $layoutType = $cat->layout_type ?? 'large';
            $catColor = !empty($cat->color)
                ? $this->sanitize((string)$cat->color)
                : 'var(--color-primary)';
            $colorStyle = $catColor !== 'var(--color-primary)' ? " style='color: {$catColor};'" : '';

            $iconMarkup = is_fa_icon($rawIcon)
                ? "<i class='" . sanitize(normalize_fa_icon($rawIcon, 'fa-folder')) . "'></i>"
                : "<span>" . sanitize($rawIcon) . "</span>";

            $catUrl = route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]);
            $compactModifier = $layoutType === 'compact' ? ' category-card--compact' : '';
            $cardStyle = $catColor !== 'var(--color-primary)' ? " style='--category-accent: {$catColor};'" : '';

            $threadCount = (int)($cat->threads_count ?? ($cat->thread_count ?? ($threadRepo !== null ? $threadRepo->count(['category_id' => $catId]) : 0)));
            $topicsWord = $threadCount === 1
                ? (string)__('components.category_list.topics_count_single', ['count' => (string)$threadCount])
                : (string)__('components.category_list.topics_count_multiple', ['count' => (string)$threadCount]);

            $html .= "<div class='category-card card{$compactModifier}' data-item-id='{$catId}' data-category-id='{$catId}' data-href='{$catUrl}' role='link' tabindex='0'{$cardStyle}>
                <div class='category-card__inner'>";

            if ($showIcons) {
                $html .= "<div class='category-card__icon'{$colorStyle}>{$iconMarkup}</div>";
            }

            $html .= "<div class='category-card__content'>
                    <div class='category-card__top'>
                        <h3 class='category-card__title'>
                            <a href='{$catUrl}' class='category-card__title-link'>{$name}</a>
                        </h3>
                    </div>";

            if ($desc !== '') {
                $html .= "<p class='category-card__desc'>{$desc}</p>";
            }

            $postCount = (int)($cat->posts_count ?? ($cat->post_count ?? 0));

            $html .= "<div class='category-card__meta'>
                <span class='category-card__meta-item category-card__meta-item--topics'>
                    <i class='fa-regular fa-comments text-[11px] mr-1'></i>{$topicsWord}
                </span>";

            if ($postCount > 0) {
                $postsWord = $postCount === 1
                    ? (string)__('components.category_list.posts_count_single', ['count' => (string)$postCount])
                    : (string)__('components.category_list.posts_count_multiple', ['count' => (string)$postCount]);
                $html .= "<span class='category-card__meta-item category-card__meta-item--posts'>
                    <i class='fa-regular fa-message text-[11px] mr-1'></i>{$postsWord}
                </span>";
            }

            $html .= "</div>";

            if ($showSub && !empty($subCategoriesMap[$catId])) {
                $allSubs = $subCategoriesMap[$catId];
                $visibleSubs = array_slice($allSubs, 0, 2);
                $remainingSubs = count($allSubs) - 2;

                $html .= "<div class='category-card__subcategories'>";
                foreach ($visibleSubs as $subCat) {
                    $subName = $this->sanitize(localized_value($subCat->name ?? ''));
                    $subId = (int)($subCat->id ?? 0);
                    $subSlug = (string)($subCat->slug ?? $subId);
                    if ($subSlug === '') {
                        $subSlug = (string)$subId;
                    }
                    $rawSubIcon = (string)($subCat->icon ?? 'fa-folder');
                    $subIconMarkup = is_fa_icon($rawSubIcon)
                        ? "<i class='" . sanitize(normalize_fa_icon($rawSubIcon, 'fa-folder')) . " subcategory-pill__icon'></i>"
                        : "<span class='subcategory-pill__icon'>" . sanitize($rawSubIcon) . "</span>";
                    $subUrl = route('categories.show', ['slug' => $subSlug, 'id' => (string)$subId]);

                    $html .= "<a href='{$subUrl}' class='subcategory-pill'>
                        {$subIconMarkup}
                        <span>{$subName}</span>
                    </a>";
                }

                if ($remainingSubs > 0) {
                    $moreLabel = (string)__('theme.sidebar_nav.subcategories_more', ['count' => (string)$remainingSubs]);
                    $html .= "<a href='{$catUrl}' class='subcategory-pill subcategory-pill--more'>
                        <span>{$moreLabel}</span>
                    </a>";
                }
                $html .= "</div>";
            }

            $html .= "</div><div class='category-card__action' aria-hidden='true'><i class='fa-solid fa-chevron-right category-card__arrow'></i></div></div></div>";
        }

        $html .= "</div>";

        if ($hasMoreCategories) {
            $html .= "<div class='category-section__footer text-center pt-3'>
                <a href='{$allCategoriesUrl}' class='btn btn--ghost btn--sm'>
                    <span>{$viewAllLabel}</span>
                    <i class='fa-solid fa-arrow-right ml-1 text-xs'></i>
                </a>
            </div>";
        }

        $html .= "</section>";
        return $html;
    }
}
