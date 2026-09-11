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

        $html = "<section class='panel category-section forum-card' id='widget-{$widgetId}'>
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

        foreach ($parentCategories as $cat) {
            $catId = (int)($cat->id ?? 0);
            $name = $this->sanitize($cat->name ?? '');
            $catSlug = $this->sanitize((string)($cat->slug ?? $catId));
            if ($catSlug === '') {
                $catSlug = (string)$catId;
            }
            $desc = $this->sanitize($cat->description ?? '');
            $rawIcon = (string)($cat->icon ?? 'fa-folder');
            $layoutType = $cat->layout_type ?? 'large';

            $accentClass = 'category-card__icon--accent-' . ($catId % 6);

            $iconMarkup = is_fa_icon($rawIcon)
                ? "<i class='" . htmlspecialchars(normalize_fa_icon($rawIcon, 'fa-folder')) . "'></i>"
                : "<span>" . htmlspecialchars($rawIcon) . "</span>";

            $catUrl = function_exists('route')
                ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId])
                : site_url('/category/' . $catSlug);
            $compactModifier = $layoutType === 'compact' ? ' category-card--compact' : '';

            $threadCount = (int)($cat->threads_count ?? ($cat->thread_count ?? ($threadRepo !== null ? $threadRepo->count(['category_id' => $catId]) : 0)));
            $lastAct = $cat->last_activity ?? ($cat->updated_at ?? ($cat->created_at ?? null));
            $lastActStr = $lastAct && function_exists('format_localized_date') ? format_localized_date((string)$lastAct) : '';
            $topicsWord = $threadCount === 1
                ? (string)__('components.category_list.topics_count_single', ['count' => (string)$threadCount])
                : (string)__('components.category_list.topics_count_multiple', ['count' => (string)$threadCount]);

            $html .= "<div class='category-card{$compactModifier}'>
                <div class='category-card__inner'>";

            if ($showIcons) {
                $html .= "<div class='category-card__icon {$accentClass}'>{$iconMarkup}</div>";
            }

            $html .= "<div class='category-card__content'>
                    <div class='category-card__top'>
                        <h3 class='category-card__title'>
                            <a href='{$catUrl}'>{$name}</a>
                        </h3>
                    </div>";

            if ($desc !== '') {
                $html .= "<p class='category-card__desc'>{$desc}</p>";
            }

            $html .= "<div class='category-card__meta'>
                <span class='category-card__meta-item'>
                    <i class='fa-regular fa-comments text-[11px] mr-1'></i>{$topicsWord}
                </span>";
            if ($lastActStr !== '') {
                $html .= "<span class='category-card__meta-separator'>·</span>
                <span class='category-card__meta-item'>
                    <i class='fa-regular fa-clock text-[11px] mr-1'></i>{$lastActStr}
                </span>";
            }
            $html .= "</div>";

            if ($showSub && !empty($subCategoriesMap[$catId])) {
                $html .= "<div class='category-card__subcategories'>";
                foreach ($subCategoriesMap[$catId] as $subCat) {
                    $subName = $this->sanitize($subCat->name ?? '');
                    $subId = (int)($subCat->id ?? 0);
                    $subSlug = (string)($subCat->slug ?? $subId);
                    if ($subSlug === '') {
                        $subSlug = (string)$subId;
                    }
                    $rawSubIcon = (string)($subCat->icon ?? 'fa-folder');
                    $subIconMarkup = is_fa_icon($rawSubIcon)
                        ? "<i class='" . htmlspecialchars(normalize_fa_icon($rawSubIcon, 'fa-folder')) . " subcategory-pill__icon'></i>"
                        : "<span class='subcategory-pill__icon'>" . htmlspecialchars($rawSubIcon) . "</span>";
                    $subUrl = function_exists('route')
                        ? route('categories.show', ['slug' => $subSlug, 'id' => (string)$subId])
                        : site_url('/category/' . $subSlug);

                    $html .= "<a href='{$subUrl}' class='subcategory-pill'>
                        {$subIconMarkup}
                        <span>{$subName}</span>
                    </a>";
                }
                $html .= "</div>";
            }

            $html .= "</div></div></div>";
        }

        $html .= "</div></section>";
        return $html;
    }
}
