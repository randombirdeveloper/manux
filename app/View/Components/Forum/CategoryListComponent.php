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
            'subtitle' => '',
            'anime_title' => '',
            'anime_description' => '',
            'layout' => 'grid',
            'columns' => 2,
            'limit' => 0,
            'manual_order' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'scope' => 'select:all,showcase,root,subcategories',
            'show_subcategories' => 'boolean',
            'show_icons' => 'boolean',
            'title' => 'text',
            'subtitle' => 'textarea',
            'anime_title' => 'text',
            'anime_description' => 'textarea',
            'layout' => 'select:grid,list,showcase',
            'columns' => 'select:1,2,3,4',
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
        $layoutMode = (string)($p['layout'] ?? 'grid');
        $presentation = (string)($props['presentation'] ?? '');
        $isShowcase = ($scope === 'showcase' || $layoutMode === 'showcase' || $presentation === 'showcase' || (!empty($slots['showcase']) && empty($slots['is_categories'])));
        $curCatId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;

        if (array_key_exists('categories', $slots)) {
            $categories = is_array($slots['categories']) ? $slots['categories'] : [];
        } else {
            $provider = new \App\View\DataBinding\CategoryDataProvider();
            $categories = $provider->getData([
                'scope' => $isShowcase ? 'showcase' : $scope,
                'showcase' => $isShowcase,
                'current_category_id' => $curCatId,
                'limit' => $isShowcase ? 10 : ($p['limit'] ?? 0),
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
                return ($orderMap[(int)($a->id ?? 0)] ?? 999999) <=> ($orderMap[(int)($b->id ?? 0)] ?? 999999);
            });
        }

        $cookieCatMode = (string)($_COOKIE['category_view_mode'] ?? '');
        $cols = (int)($p['columns'] ?? ($layoutMode === 'list' ? 1 : 2));
        $isGrid = $cookieCatMode === 'single' || $cookieCatMode === 'list'
            ? false
            : ($cookieCatMode === 'double' || $cookieCatMode === 'grid' ? true : ($cols !== 1 && $layoutMode !== 'list'));
        $gridColsClass = $isGrid ? 'category-grid category-grid--cols-2' : 'category-grid category-grid--cols-1 category-grid--list';
        $allCategoriesUrl = route('categories.index');
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $contextKey = $curCatId > 0 ? "cat_{$curCatId}" : ($isShowcase ? 'home' : 'categories');
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        $sectionRenderer = new CategorySectionRenderer();
        $cardRenderer = fn (object $cat, bool $isAnime): string => $this->renderCategoryCard($cat, $subCategoriesMap, $showIcons, $showSub, $isAnime);

        if ($isShowcase && !empty($parentCategories)) {
            return $sectionRenderer->renderShowcase($parentCategories, $widgetId, $gridColsClass, $allCategoriesUrl, $isGrid, $collapseLabel, $expandLabel, $storageKey, $cardRenderer, $p);
        }

        return $sectionRenderer->renderArchive($parentCategories, $widgetId, $bodyId, $title, $defaultTitle, $gridColsClass, $isGrid, $collapseLabel, $expandLabel, $storageKey, $allCategoriesUrl, isset($p['limit']) ? (int)$p['limit'] : 0, $cardRenderer);
    }

    private function renderCategoryCard(
        object $cat,
        array $subCategoriesMap,
        bool $showIcons,
        bool $showSub,
        bool $isAnime
    ): string {
        $catId = (int)($cat->id ?? 0);
        $name = $this->sanitize(localized_value($cat->name ?? ''));
        $catSlug = $this->sanitize((string)($cat->slug ?? $catId));
        if ($catSlug === '') {
            $catSlug = (string)$catId;
        }
        $desc = $this->sanitize(localized_value($cat->description ?? ''));
        $rawIcon = (string)($cat->icon ?? 'fa-folder');
        $catImage = trim((string)($cat->image ?? ''));
        $layoutType = $cat->layout_type ?? 'large';
        $catColor = !empty($cat->color)
            ? $this->sanitize((string)$cat->color)
            : 'var(--color-primary)';
        $colorStyle = $catColor !== 'var(--color-primary)' ? " style='color: {$catColor};'" : '';

        $iconMarkup = is_fa_icon($rawIcon)
            ? "<i class='" . sanitize(normalize_fa_icon($rawIcon, 'fa-folder')) . "'></i>"
            : "<span>" . sanitize($rawIcon) . "</span>";

        $catUrl = route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]);
        $compactModifier = match ($layoutType) {
            'compact' => ' category-card--compact',
            default => '',
        };
        $animeModifier = $isAnime ? ' category-card--anime' : '';
        $cardStyle = $catColor !== 'var(--color-primary)' ? " style='--category-accent: {$catColor};'" : '';

        $threadCount = (int)($cat->threads_count ?? 0);
        $topicsWord = $threadCount === 1
            ? (string)__('components.category_list.topics_count_single', ['count' => (string)$threadCount])
            : (string)__('components.category_list.topics_count_multiple', ['count' => (string)$threadCount]);

        $postCount = (int)($cat->posts_count ?? 0);

        $html = "<div class='category-card card{$compactModifier}{$animeModifier}' data-item-id='{$catId}' data-category-id='{$catId}' data-href='{$catUrl}' role='link' tabindex='0'{$cardStyle}>
            <div class='category-card__inner'>";

        if ($showIcons) {
            if ($catImage !== '') {
                $imageAlt = $this->sanitize(localized_value($cat->image_alt ?? $cat->name ?? ''));
                $imageMarkup = "<img src='" . sanitize($catImage) . "' alt='{$imageAlt}' class='category-card__image category-card__cover' loading='lazy' width='64' height='80' onerror=\"this.style.display='none';var fb=this.nextElementSibling;if(fb){fb.style.display='flex';}\" /><span class='category-card__fallback-icon' style='display:none;' aria-hidden='true'>{$iconMarkup}</span>";
                $iconBoxClass = 'category-card__icon category-card__icon--cover';
            } else {
                $imageMarkup = "<span class='category-card__fallback-icon category-card__fallback-icon--visible' aria-hidden='true'>{$iconMarkup}</span>";
                $iconBoxClass = 'category-card__icon';
            }
            $html .= "<div class='{$iconBoxClass}'{$colorStyle}>{$imageMarkup}</div>";
        }

        $badgeMarkup = '';
        $homepageLabel = trim((string)($cat->homepage_label ?? ''));
        if ($homepageLabel !== '') {
            $badgeMarkup = "<span class='category-card__badge badge badge--xs ml-2 text-[10px] py-0.5 px-1.5 font-medium bg-amber-500/15 text-amber-400 border border-amber-500/30 rounded'>{$this->sanitize($homepageLabel)}</span>";
        }

        $html .= "<div class='category-card__content'>
                <div class='category-card__top'>
                    <h3 class='category-card__title inline-flex items-center flex-wrap'>
                        <a href='{$catUrl}' class='category-card__title-link'>{$name}</a>
                        {$badgeMarkup}
                    </h3>
                </div>";

        if ($desc !== '') {
            $html .= "<p class='category-card__desc'>{$desc}</p>";
        }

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

        $lastPostCardHtml = (new CategorySectionRenderer())->renderLastPostCard($cat, $catId);

        $html .= "</div>{$lastPostCardHtml}<div class='category-card__action' aria-hidden='true'><i class='fa-solid fa-chevron-right category-card__arrow'></i></div></div></div>";

        return $html;
    }
}
