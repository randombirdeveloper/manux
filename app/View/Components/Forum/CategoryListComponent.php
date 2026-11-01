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
        $customColor = $catColor !== 'var(--color-primary)' ? $catColor : '';
        $iconIsFa = is_fa_icon($rawIcon);
        $iconValue = $iconIsFa ? sanitize(normalize_fa_icon($rawIcon, 'fa-folder')) : sanitize($rawIcon);
        $catUrl = route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]);
        $compactModifier = match ($layoutType) {
            'compact' => ' category-card--compact',
            default => '',
        };
        $animeModifier = $isAnime ? ' category-card--anime' : '';

        $threadCount = (int)($cat->threads_count ?? 0);
        $topicsWord = $threadCount === 1
            ? (string)__('components.category_list.topics_count_single', ['count' => (string)$threadCount])
            : (string)__('components.category_list.topics_count_multiple', ['count' => (string)$threadCount]);

        $postCount = (int)($cat->posts_count ?? 0);
        $postsWord = $postCount > 0
            ? ($postCount === 1
                ? (string)__('components.category_list.posts_count_single', ['count' => (string)$postCount])
                : (string)__('components.category_list.posts_count_multiple', ['count' => (string)$postCount]))
            : '';

        $imageAlt = $catImage !== '' ? $this->sanitize(localized_value($cat->image_alt ?? $cat->name ?? '')) : '';
        $iconBoxClass = $catImage !== '' ? 'category-card__icon category-card__icon--cover' : 'category-card__icon';
        $homepageLabel = trim((string)($cat->homepage_label ?? ''));

        $subPills = [];
        $moreLabel = '';
        if ($showSub && !empty($subCategoriesMap[$catId])) {
            $allSubs = $subCategoriesMap[$catId];
            $visibleSubs = array_slice($allSubs, 0, 2);
            $remainingSubs = count($allSubs) - 2;
            foreach ($visibleSubs as $subCat) {
                $subId = (int)($subCat->id ?? 0);
                $subSlug = (string)($subCat->slug ?? $subId);
                if ($subSlug === '') {
                    $subSlug = (string)$subId;
                }
                $rawSubIcon = (string)($subCat->icon ?? 'fa-folder');
                $subIsFa = is_fa_icon($rawSubIcon);
                $subPills[] = [
                    'name' => $this->sanitize(localized_value($subCat->name ?? '')),
                    'url' => route('categories.show', ['slug' => $subSlug, 'id' => (string)$subId]),
                    'isFa' => $subIsFa,
                    'icon' => $subIsFa ? sanitize(normalize_fa_icon($rawSubIcon, 'fa-folder')) : sanitize($rawSubIcon),
                ];
            }
            if ($remainingSubs > 0) {
                $moreLabel = (string)__('theme.sidebar_nav.subcategories_more', ['count' => (string)$remainingSubs]);
            }
        }

        return $this->renderView('theme.default.block.forum.category_card', [
            'compactModifier' => $compactModifier,
            'animeModifier' => $animeModifier,
            'catId' => $catId,
            'catUrl' => $catUrl,
            'customColor' => $customColor,
            'showIcons' => $showIcons,
            'iconBoxClass' => $iconBoxClass,
            'catImage' => $catImage !== '' ? sanitize($catImage) : '',
            'imageAlt' => $imageAlt,
            'iconIsFa' => $iconIsFa,
            'iconValue' => $iconValue,
            'name' => $name,
            'homepageLabel' => $homepageLabel !== '' ? $this->sanitize($homepageLabel) : '',
            'desc' => $desc,
            'topicsWord' => $topicsWord,
            'postsWord' => $postsWord,
            'subPills' => $subPills,
            'moreLabel' => $moreLabel,
            'lastPostCardHtml' => (new CategorySectionRenderer())->renderLastPostCard($cat, $catId),
        ]);
    }
}
