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
        $isShowcase = ($scope === 'showcase' || $layoutMode === 'showcase' || (!empty($slots['showcase']) && empty($slots['is_categories'])));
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
                $posA = $orderMap[(int)($a->id ?? 0)] ?? 999999;
                $posB = $orderMap[(int)($b->id ?? 0)] ?? 999999;
                return $posA <=> $posB;
            });
        }

        $cols = (int)($p['columns'] ?? ($layoutMode === 'list' ? 1 : 2));
        $isGrid = $cols !== 1 && $layoutMode !== 'list';

        $gridColsClass = $isGrid
            ? 'category-grid category-grid--cols-2'
            : 'category-grid category-grid--cols-1 category-grid--list';

        $allCategoriesUrl = route('categories.index');
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $contextKey = $curCatId > 0 ? "cat_{$curCatId}" : ($isShowcase ? 'home' : 'categories');
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        if ($isShowcase && !empty($parentCategories)) {
            return $this->renderShowcase(
                parentCategories: $parentCategories,
                subCategoriesMap: $subCategoriesMap,
                widgetId: $widgetId,
                title: $title,
                gridColsClass: $gridColsClass,
                allCategoriesUrl: $allCategoriesUrl,
                showIcons: $showIcons,
                showSub: $showSub,
                isGrid: $isGrid,
                collapseLabel: $collapseLabel,
                expandLabel: $expandLabel,
                storageKey: $storageKey
            );
        }

        return $this->renderArchive(
            parentCategories: $parentCategories,
            subCategoriesMap: $subCategoriesMap,
            widgetId: $widgetId,
            bodyId: $bodyId,
            title: $title,
            defaultTitle: $defaultTitle,
            gridColsClass: $gridColsClass,
            isGrid: $isGrid,
            collapseLabel: $collapseLabel,
            expandLabel: $expandLabel,
            storageKey: $storageKey,
            allCategoriesUrl: $allCategoriesUrl,
            showIcons: $showIcons,
            showSub: $showSub,
            p: $p
        );
    }

    private function renderShowcase(
        array $parentCategories,
        array $subCategoriesMap,
        string $widgetId,
        string $title,
        string $gridColsClass,
        string $allCategoriesUrl,
        bool $showIcons,
        bool $showSub,
        bool $isGrid,
        string $collapseLabel,
        string $expandLabel,
        string $storageKey
    ): string {
        $cats = array_slice($parentCategories, 0, 10);
        usort($cats, static fn (object $a, object $b): int => ((int)($a->homepage_order ?? 0)) <=> ((int)($b->homepage_order ?? 0)));

        $communityCats = [];
        $animeCats = [];

        foreach ($cats as $cat) {
            $variant = (string)($cat->homepage_variant ?? 'standard');
            $secKey = (string)($cat->section_key ?? '');
            if ($variant === 'anime' || $secKey === 'anime_titles') {
                $animeCats[] = $cat;
            } else {
                $communityCats[] = $cat;
            }
        }

        $commTitle = (string)__('theme.home.featured_community_title');
        $commDesc = (string)__('theme.home.featured_community_desc');
        $animeTitle = (string)__('theme.home.popular_anime_title');
        $animeDesc = (string)__('theme.home.popular_anime_desc');
        $viewAllCommLabel = (string)__('theme.home.view_all_categories');
        $viewAllAnimeLabel = (string)__('theme.home.view_all_anime');
        $viewModeLabel = (string)__('components.category_list.view_mode');
        $viewDoubleLabel = (string)__('theme.discussions.view_double');
        $viewSingleLabel = (string)__('theme.discussions.view_single');
        $doubleActive = $isGrid ? ' view-mode-btn--active' : '';
        $singleActive = !$isGrid ? ' view-mode-btn--active' : '';
        $isDoubleStr = $isGrid ? 'true' : 'false';
        $isSingleStr = !$isGrid ? 'true' : 'false';
        $showcaseTarget = '#widget-' . $widgetId;

        $html = "<div class='category-showcase' id='widget-{$widgetId}'>";

        if (!empty($communityCats)) {
            $html .= "<section class='category-showcase__section forum-card panel'>
                <div class='category-showcase__header'>
                    <div class='category-showcase__heading'>
                        <h2 class='category-showcase__title'>
                            <i class='fa-solid fa-comments category-showcase__title-icon' aria-hidden='true'></i>
                            <span>{$this->sanitize($commTitle)}</span>
                        </h2>
                        <p class='category-showcase__description'>{$this->sanitize($commDesc)}</p>
                    </div>
                    <div class='category-showcase__actions'>
                        <div class='view-mode-switcher category-showcase__view-switcher' role='group' aria-label='{$viewModeLabel}'>
                            <button type='button' class='view-mode-btn{$doubleActive}' data-category-view='double' data-target='{$showcaseTarget}' aria-pressed='{$isDoubleStr}' aria-label='{$viewDoubleLabel}' title='{$viewDoubleLabel}'><i class='fa-solid fa-table-columns'></i></button>
                            <button type='button' class='view-mode-btn{$singleActive}' data-category-view='single' data-target='{$showcaseTarget}' aria-pressed='{$isSingleStr}' aria-label='{$viewSingleLabel}' title='{$viewSingleLabel}'><i class='fa-solid fa-bars'></i></button>
                        </div>
                        <span class='category-showcase__count badge badge--secondary'>" . count($communityCats) . " kategori</span>
                        <button type='button' class='category-showcase__collapse-btn panel__collapse-btn' data-collapse-target='#{$widgetId}-community' data-collapse-storage='{$storageKey}-community' aria-controls='{$widgetId}-community' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'><i class='fa-solid fa-chevron-up panel__collapse-icon'></i></button>
                    </div>
                </div>
                <div id='{$widgetId}-community' class='category-showcase__collapse-content'>
                <div class='category-showcase__body {$gridColsClass} category-grid--showcase'>";

            foreach ($communityCats as $cat) {
                $html .= $this->renderCategoryCard($cat, $subCategoriesMap, $showIcons, $showSub, false);
            }

            $html .= "</div>
                <div class='category-showcase__footer'>
                    <a href='{$allCategoriesUrl}' class='category-showcase__all-link btn btn--ghost btn--sm'>
                        <span>{$this->sanitize($viewAllCommLabel)}</span>
                        <i class='fa-solid fa-arrow-right text-[11px]'></i>
                    </a>
                </div>
                </div>
            </section>";
        }

        if (!empty($animeCats)) {
            $html .= "<section class='category-showcase__section forum-card panel'>
                <div class='category-showcase__header'>
                    <div class='category-showcase__heading'>
                        <h2 class='category-showcase__title'>
                            <i class='fa-solid fa-fire category-showcase__title-icon category-showcase__title-icon--anime' aria-hidden='true'></i>
                            <span>{$this->sanitize($animeTitle)}</span>
                        </h2>
                        <p class='category-showcase__description'>{$this->sanitize($animeDesc)}</p>
                    </div>
                    <div class='category-showcase__actions'>
                        <div class='view-mode-switcher category-showcase__view-switcher' role='group' aria-label='{$viewModeLabel}'>
                            <button type='button' class='view-mode-btn{$doubleActive}' data-category-view='double' data-target='{$showcaseTarget}' aria-pressed='{$isDoubleStr}' aria-label='{$viewDoubleLabel}' title='{$viewDoubleLabel}'><i class='fa-solid fa-table-columns'></i></button>
                            <button type='button' class='view-mode-btn{$singleActive}' data-category-view='single' data-target='{$showcaseTarget}' aria-pressed='{$isSingleStr}' aria-label='{$viewSingleLabel}' title='{$viewSingleLabel}'><i class='fa-solid fa-bars'></i></button>
                        </div>
                        <span class='category-showcase__count badge badge--secondary'>" . count($animeCats) . " yapım</span>
                        <button type='button' class='category-showcase__collapse-btn panel__collapse-btn' data-collapse-target='#{$widgetId}-anime' data-collapse-storage='{$storageKey}-anime' aria-controls='{$widgetId}-anime' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'><i class='fa-solid fa-chevron-up panel__collapse-icon'></i></button>
                    </div>
                </div>
                <div id='{$widgetId}-anime' class='category-showcase__collapse-content'>
                <div class='category-showcase__body {$gridColsClass} category-grid--showcase'>";

            foreach ($animeCats as $cat) {
                $html .= $this->renderCategoryCard($cat, $subCategoriesMap, $showIcons, $showSub, true);
            }

            $html .= "</div>
                <div class='category-showcase__footer'>
                    <a href='{$allCategoriesUrl}' class='category-showcase__all-link btn btn--ghost btn--sm'>
                        <span>{$this->sanitize($viewAllAnimeLabel)}</span>
                        <i class='fa-solid fa-arrow-right text-[11px]'></i>
                    </a>
                </div>
                </div>
            </section>";
        }

        $html .= "</div>";
        return $html;
    }

    private function renderArchive(
        array $parentCategories,
        array $subCategoriesMap,
        string $widgetId,
        string $bodyId,
        string $title,
        string $defaultTitle,
        string $gridColsClass,
        bool $isGrid,
        string $collapseLabel,
        string $expandLabel,
        string $storageKey,
        string $allCategoriesUrl,
        bool $showIcons,
        bool $showSub,
        array $p
    ): string {
        $catsCount = count($parentCategories);
        $catsCountBadge = $catsCount === 1
            ? (string)__('components.category_list.count_single', ['count' => (string)$catsCount])
            : (string)__('components.category_list.count_multiple', ['count' => (string)$catsCount]);

        $viewModeLabel = (string)__('components.category_list.view_mode');
        $viewDoubleLabel = (string)__('theme.discussions.view_double');
        $viewSingleLabel = (string)__('theme.discussions.view_single');
        $doubleActive = $isGrid ? ' view-mode-btn--active' : '';
        $singleActive = !$isGrid ? ' view-mode-btn--active' : '';
        $isDoubleStr = $isGrid ? 'true' : 'false';
        $isSingleStr = !$isGrid ? 'true' : 'false';

        $limit = isset($p['limit']) ? (int)$p['limit'] : 0;
        $hasMoreCategories = $limit > 0 && count($parentCategories) > $limit;
        $displayedCategories = ($limit > 0 && count($parentCategories) > $limit)
            ? array_slice($parentCategories, 0, $limit)
            : $parentCategories;

        $sectionOrder = array_flip(['community', 'daily', 'technology', 'culture', 'gaming', 'anime_general', 'anime_titles', 'other']);
        usort($displayedCategories, static function (object $left, object $right) use ($sectionOrder): int {
            $leftSection = (string)($left->section_key ?? 'other');
            $rightSection = (string)($right->section_key ?? 'other');
            $sectionComparison = ($sectionOrder[$leftSection] ?? 999) <=> ($sectionOrder[$rightSection] ?? 999);
            return $sectionComparison !== 0
                ? $sectionComparison
                : ((int)($left->order_position ?? 0) <=> (int)($right->order_position ?? 0));
        });

        $groupedCategories = [];
        foreach ($displayedCategories as $displayedCategory) {
            $groupedCategories[(string)($displayedCategory->section_key ?? 'other')][] = $displayedCategory;
        }

        $searchPlaceholder = 'Kategorilerde ara...';
        $filterAll = 'Tümü';
        $filterCommunity = 'Topluluk';
        $filterTech = 'Teknoloji';
        $filterAnime = 'Anime & Manga';

        $html = "<section class='panel category-section forum-card category-block' id='widget-{$widgetId}' data-category-filter-root>
            <div class='panel__header category-section__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-folder-tree'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <div class='view-mode-switcher' role='group' aria-label='{$viewModeLabel}'>
                        <button type='button' class='view-mode-btn{$doubleActive}' data-category-view='double' data-target='#{$bodyId}' aria-pressed='{$isDoubleStr}' aria-label='{$viewDoubleLabel}' title='{$viewDoubleLabel}'>
                            <i class='fa-solid fa-table-columns'></i>
                        </button>
                        <button type='button' class='view-mode-btn{$singleActive}' data-category-view='single' data-target='#{$bodyId}' aria-pressed='{$isSingleStr}' aria-label='{$viewSingleLabel}' title='{$viewSingleLabel}'>
                            <i class='fa-solid fa-bars'></i>
                        </button>
                    </div>
                    <span class='badge badge--secondary'>{$catsCountBadge}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>";

        if (!empty($parentCategories)) {
            $html .= "<div class='category-archive-toolbar'>
                <div class='category-archive-toolbar__inner'>
                    <div class='category-archive-search'>
                        <i class='fa-solid fa-magnifying-glass category-archive-search__icon' aria-hidden='true'></i>
                        <input type='search' id='categoryArchiveSearchInput-{$widgetId}' data-category-filter-search class='category-archive-search__input' placeholder='{$searchPlaceholder}' autocomplete='off' />
                        <button type='button' id='categoryArchiveSearchClear-{$widgetId}' data-category-filter-clear class='category-archive-search__clear' hidden aria-label='Temizle'>
                            <i class='fa-solid fa-xmark'></i>
                        </button>
                    </div>
                    <div class='category-archive-filters' role='tablist'>
                        <button type='button' class='category-filter-pill category-filter-pill--active' data-cat-filter='all' aria-pressed='true'>{$filterAll}</button>
                        <button type='button' class='category-filter-pill' data-cat-filter='community' aria-pressed='false'>{$filterCommunity}</button>
                        <button type='button' class='category-filter-pill' data-cat-filter='technology' aria-pressed='false'>{$filterTech}</button>
                        <button type='button' class='category-filter-pill' data-cat-filter='anime' aria-pressed='false'>{$filterAnime}</button>
                    </div>
                </div>
            </div>";
        }

        $html .= "<div id='{$bodyId}' class='category-groups'>";

        if (empty($groupedCategories)) {
            $html .= "<div class='{$gridColsClass}'><div class='text-sm text-[var(--color-text-muted)] py-4 text-center w-full'>Kategori bulunamadı.</div></div>";
        } else {
            foreach ($groupedCategories as $sectionKey => $sectionCategories) {
                $safeSectionKey = preg_replace('/[^a-z0-9_-]+/', '-', $sectionKey) ?: 'other';
                $sectionTitleKey = 'community_taxonomy.sections.' . $sectionKey . '.name';
                $sectionDescriptionKey = 'community_taxonomy.sections.' . $sectionKey . '.description';
                $sectionTitle = $sectionKey === 'other' ? $defaultTitle : (string)__($sectionTitleKey);
                $sectionDescription = $sectionKey === 'other' ? '' : (string)__($sectionDescriptionKey);
                $sectionBodyId = $bodyId . '-' . $safeSectionKey;
                $sectionStorageKey = $storageKey . '-' . $safeSectionKey;
                $sectionClass = $sectionKey === 'anime_titles' ? ' category-group--anime-titles' : '';

                $html .= "<section class='category-group{$sectionClass}' data-category-group='{$safeSectionKey}'>
                    <header class='category-group__header' data-group-header-toggle='true'>
                        <div class='category-group__header-left'>
                            <h3 class='category-group__title'>{$this->sanitize($sectionTitle)}</h3>";
                if ($sectionDescription !== '') {
                    $html .= "<p class='category-group__description'>{$this->sanitize($sectionDescription)}</p>";
                }
                $html .= "</div>
                        <div class='category-group__header-right'>
                            <span class='category-group__count badge badge--secondary'>" . count($sectionCategories) . " kategori</span>
                            <button type='button' class='category-group__collapse-btn panel__collapse-btn' data-collapse-target='#{$sectionBodyId}' data-collapse-storage='{$sectionStorageKey}' aria-controls='{$sectionBodyId}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                                <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                            </button>
                        </div>
                    </header>
                    <div id='{$sectionBodyId}' class='category-group__body {$gridColsClass}'>";

                foreach ($sectionCategories as $cat) {
                    $isAnimeVariant = ($cat->homepage_variant ?? 'standard') === 'anime' || $sectionKey === 'anime_titles';
                    $html .= $this->renderCategoryCard($cat, $subCategoriesMap, $showIcons, $showSub, $isAnimeVariant);
                }

                $html .= "</div></section>";
            }

            $html .= "<div class='category-filter-empty text-sm text-[var(--color-text-muted)] py-6 text-center w-full' data-category-filter-empty hidden role='status' aria-live='polite'><span>Eşleşen kategori bulunamadı.</span></div>";
        }

        $html .= "</div>";

        if ($hasMoreCategories) {
            $viewAllLabel = (string)__('theme.header.view_all');
            $html .= "<div class='category-section__footer text-center pt-3 pb-4'>
                <a href='{$allCategoriesUrl}' class='btn btn--ghost btn--sm'>
                    <span>{$viewAllLabel}</span>
                    <i class='fa-solid fa-arrow-right ml-1 text-xs'></i>
                </a>
            </div>";
        }

        $html .= "</section>";
        return $html;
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

        $html .= "</div><div class='category-card__action' aria-hidden='true'><i class='fa-solid fa-chevron-right category-card__arrow'></i></div></div></div>";

        return $html;
    }
}
