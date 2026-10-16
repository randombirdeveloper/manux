<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use Closure;

final class CategorySectionRenderer
{
    public function renderShowcase(
        array $parentCategories,
        string $widgetId,
        string $gridColsClass,
        string $allCategoriesUrl,
        bool $isGrid,
        string $collapseLabel,
        string $expandLabel,
        string $storageKey,
        Closure $cardRenderer,
        array $customProps = []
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

        $commTitle = !empty($customProps['title']) ? sanitize((string)$customProps['title']) : sanitize((string)__('theme.home.featured_community_title'));
        $commDesc = !empty($customProps['subtitle'])
            ? sanitize((string)$customProps['subtitle'])
            : (!empty($customProps['description']) ? sanitize((string)$customProps['description']) : sanitize((string)__('theme.home.featured_community_desc')));
        $animeTitle = !empty($customProps['anime_title']) ? sanitize((string)$customProps['anime_title']) : sanitize((string)__('theme.home.popular_anime_title'));
        $animeDesc = !empty($customProps['anime_description']) ? sanitize((string)$customProps['anime_description']) : sanitize((string)__('theme.home.popular_anime_desc'));
        $viewAllCommLabel = sanitize((string)__('theme.home.view_all_categories'));
        $viewAllAnimeLabel = sanitize((string)__('theme.home.view_all_anime'));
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
            $html .= $this->renderShowcaseBlock($communityCats, false, 'fa-solid fa-comments category-showcase__title-icon', $commTitle, $commDesc, $viewAllCommLabel, "{$widgetId}-community", "{$storageKey}-community", $showcaseTarget, $gridColsClass, $allCategoriesUrl, $viewModeLabel, $viewDoubleLabel, $viewSingleLabel, $doubleActive, $singleActive, $isDoubleStr, $isSingleStr, $collapseLabel, $expandLabel, $cardRenderer);
        }
        if (!empty($animeCats)) {
            $html .= $this->renderShowcaseBlock($animeCats, true, 'fa-solid fa-fire category-showcase__title-icon category-showcase__title-icon--anime', $animeTitle, $animeDesc, $viewAllAnimeLabel, "{$widgetId}-anime", "{$storageKey}-anime", $showcaseTarget, $gridColsClass, $allCategoriesUrl, $viewModeLabel, $viewDoubleLabel, $viewSingleLabel, $doubleActive, $singleActive, $isDoubleStr, $isSingleStr, $collapseLabel, $expandLabel, $cardRenderer);
        }

        return $html . "</div>";
    }

    private function renderShowcaseBlock(array $cats, bool $isAnime, string $iconClass, string $title, string $desc, string $viewAllLabel, string $blockId, string $storageKey, string $showcaseTarget, string $gridColsClass, string $allCategoriesUrl, string $viewModeLabel, string $viewDoubleLabel, string $viewSingleLabel, string $doubleActive, string $singleActive, string $isDoubleStr, string $isSingleStr, string $collapseLabel, string $expandLabel, Closure $cardRenderer): string
    {
        $badge = $this->formatCountBadge(count($cats));
        $cardsHtml = '';
        foreach ($cats as $cat) {
            $cardsHtml .= $cardRenderer($cat, $isAnime);
        }

        return "<section class='category-showcase__section forum-card panel'><div class='category-showcase__header'><div class='category-showcase__heading'><h2 class='category-showcase__title'><i class='{$iconClass}' aria-hidden='true'></i><span>{$title}</span></h2><p class='category-showcase__description'>{$desc}</p></div><div class='category-showcase__actions'><div class='view-mode-switcher category-showcase__view-switcher' role='group' aria-label='{$viewModeLabel}'><button type='button' class='view-mode-btn{$doubleActive}' data-category-view='double' data-target='{$showcaseTarget}' aria-pressed='{$isDoubleStr}' aria-label='{$viewDoubleLabel}' title='{$viewDoubleLabel}' data-tooltip='{$viewDoubleLabel}'><i class='fa-solid fa-table-columns'></i></button><button type='button' class='view-mode-btn{$singleActive}' data-category-view='single' data-target='{$showcaseTarget}' aria-pressed='{$isSingleStr}' aria-label='{$viewSingleLabel}' title='{$viewSingleLabel}' data-tooltip='{$viewSingleLabel}'><i class='fa-solid fa-bars'></i></button></div><span class='category-showcase__count badge badge--secondary'>{$badge}</span><button type='button' class='category-showcase__collapse-btn panel__collapse-btn' data-collapse-target='#{$blockId}' data-collapse-storage='{$storageKey}' aria-controls='{$blockId}' aria-expanded='true' aria-label='{$collapseLabel}' title='{$collapseLabel}' data-tooltip='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'><i class='fa-solid fa-chevron-up panel__collapse-icon'></i></button></div></div><div id='{$blockId}' class='category-showcase__collapse-content'><div class='category-showcase__body {$gridColsClass} category-grid--showcase'>{$cardsHtml}</div><div class='category-showcase__footer'><a href='{$allCategoriesUrl}' class='category-showcase__all-link btn btn--ghost btn--sm'><span>{$viewAllLabel}</span><i class='fa-solid fa-arrow-right text-[11px]'></i></a></div></div></section>";
    }

    public function renderArchive(array $parentCategories, string $widgetId, string $bodyId, string $title, string $defaultTitle, string $gridColsClass, bool $isGrid, string $collapseLabel, string $expandLabel, string $storageKey, string $allCategoriesUrl, int $limit, Closure $cardRenderer): string
    {
        $catsCountBadge = $this->formatCountBadge(count($parentCategories));
        $viewModeLabel = (string)__('components.category_list.view_mode');
        $viewDoubleLabel = (string)__('theme.discussions.view_double');
        $viewSingleLabel = (string)__('theme.discussions.view_single');
        $doubleActive = $isGrid ? ' view-mode-btn--active' : '';
        $singleActive = !$isGrid ? ' view-mode-btn--active' : '';
        $isDoubleStr = $isGrid ? 'true' : 'false';
        $isSingleStr = !$isGrid ? 'true' : 'false';

        $hasMoreCategories = $limit > 0 && count($parentCategories) > $limit;
        $displayedCategories = $hasMoreCategories ? array_slice($parentCategories, 0, $limit) : $parentCategories;

        $sectionOrder = array_flip(['community', 'daily', 'technology', 'culture', 'gaming', 'anime_general', 'anime_titles', 'other']);
        usort($displayedCategories, static function (object $left, object $right) use ($sectionOrder): int {
            $leftSection = (string)($left->section_key ?? 'other');
            $rightSection = (string)($right->section_key ?? 'other');
            $sectionComparison = ($sectionOrder[$leftSection] ?? 999) <=> ($sectionOrder[$rightSection] ?? 999);
            return $sectionComparison !== 0 ? $sectionComparison : ((int)($left->order_position ?? 0) <=> (int)($right->order_position ?? 0));
        });

        $groupedCategories = [];
        foreach ($displayedCategories as $displayedCategory) {
            $groupedCategories[(string)($displayedCategory->section_key ?? 'other')][] = $displayedCategory;
        }

        $searchPlaceholder = (string)__('components.category_list.search_placeholder');
        $clearLabel = (string)__('components.category_list.reset');
        $filterAll = (string)__('components.category_list.filter_all');
        $filterCommunity = (string)__('community_taxonomy.sections.community.name');
        $filterTech = (string)__('community_taxonomy.sections.technology.name');
        $filterAnime = (string)__('community_taxonomy.sections.anime_general.name');
        $emptyLabel = (string)__('components.category_list.empty');

        $html = "<section class='panel category-section forum-card category-block' id='widget-{$widgetId}' data-category-filter-root><div class='panel__header category-section__header'><h2 class='panel__title'><span class='panel__title-icon'><i class='fa-solid fa-folder-tree'></i></span><span>{$title}</span></h2><div class='panel__actions'><div class='view-mode-switcher' role='group' aria-label='{$viewModeLabel}'><button type='button' class='view-mode-btn{$doubleActive}' data-category-view='double' data-target='#{$bodyId}' aria-pressed='{$isDoubleStr}' aria-label='{$viewDoubleLabel}' title='{$viewDoubleLabel}' data-tooltip='{$viewDoubleLabel}'><i class='fa-solid fa-table-columns'></i></button><button type='button' class='view-mode-btn{$singleActive}' data-category-view='single' data-target='#{$bodyId}' aria-pressed='{$isSingleStr}' aria-label='{$viewSingleLabel}' title='{$viewSingleLabel}' data-tooltip='{$viewSingleLabel}'><i class='fa-solid fa-bars'></i></button></div><span class='badge badge--secondary'>{$catsCountBadge}</span><button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' title='{$collapseLabel}' data-tooltip='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'><i class='fa-solid fa-chevron-up panel__collapse-icon'></i></button></div></div>";

        if (!empty($parentCategories)) {
            $html .= "<div class='category-archive-toolbar'><div class='category-archive-toolbar__inner'><div class='category-archive-search'><i class='fa-solid fa-magnifying-glass category-archive-search__icon' aria-hidden='true'></i><input type='search' id='categoryArchiveSearchInput-{$widgetId}' data-category-filter-search class='category-archive-search__input' placeholder='" . sanitize($searchPlaceholder) . "' autocomplete='off' /><button type='button' id='categoryArchiveSearchClear-{$widgetId}' data-category-filter-clear class='category-archive-search__clear' hidden aria-label='" . sanitize($clearLabel) . "'><i class='fa-solid fa-xmark'></i></button></div><div class='category-archive-filters' role='tablist'><button type='button' class='category-filter-pill category-filter-pill--active' data-cat-filter='all' aria-pressed='true'>" . sanitize($filterAll) . "</button><button type='button' class='category-filter-pill' data-cat-filter='community' aria-pressed='false'>" . sanitize($filterCommunity) . "</button><button type='button' class='category-filter-pill' data-cat-filter='technology' aria-pressed='false'>" . sanitize($filterTech) . "</button><button type='button' class='category-filter-pill' data-cat-filter='anime' aria-pressed='false'>" . sanitize($filterAnime) . "</button></div></div></div>";
        }

        $html .= "<div id='{$bodyId}' class='category-groups'>";

        if (empty($groupedCategories)) {
            $html .= "<div class='{$gridColsClass}'><div class='text-sm text-[var(--color-text-muted)] py-4 text-center w-full'>" . sanitize($emptyLabel) . "</div></div>";
        } else {
            foreach ($groupedCategories as $sectionKey => $sectionCategories) {
                $safeSectionKey = preg_replace('/[^a-z0-9_-]+/', '-', $sectionKey) ?: 'other';
                $sectionNameKey = sprintf('community_taxonomy.sections.%s.name', $sectionKey);
                $sectionDescKey = sprintf('community_taxonomy.sections.%s.description', $sectionKey);
                $sectionTitle = $sectionKey === 'other' ? $defaultTitle : (string)__($sectionNameKey);
                $sectionDescription = $sectionKey === 'other' ? '' : (string)__($sectionDescKey);
                $sectionBodyId = $bodyId . '-' . $safeSectionKey;
                $sectionStorageKey = $storageKey . '-' . $safeSectionKey;
                $sectionClass = $sectionKey === 'anime_titles' ? ' category-group--anime-titles' : '';
                $sectionBadge = $this->formatCountBadge(count($sectionCategories));

                $html .= "<section class='category-group{$sectionClass}' data-category-group='{$safeSectionKey}'><header class='category-group__header' data-group-header-toggle='true'><div class='category-group__header-left'><h3 class='category-group__title'>" . sanitize($sectionTitle) . "</h3>";
                if ($sectionDescription !== '') {
                    $html .= "<p class='category-group__description'>" . sanitize($sectionDescription) . "</p>";
                }
                $html .= "</div><div class='category-group__header-right'><span class='category-group__count badge badge--secondary'>{$sectionBadge}</span><button type='button' class='category-group__collapse-btn panel__collapse-btn' data-collapse-target='#{$sectionBodyId}' data-collapse-storage='{$sectionStorageKey}' aria-controls='{$sectionBodyId}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'><i class='fa-solid fa-chevron-up panel__collapse-icon'></i></button></div></header><div id='{$sectionBodyId}' class='category-group__body {$gridColsClass}'>";

                foreach ($sectionCategories as $cat) {
                    $isAnimeVariant = ($cat->homepage_variant ?? 'standard') === 'anime' || $sectionKey === 'anime_titles';
                    $html .= $cardRenderer($cat, $isAnimeVariant);
                }

                $html .= "</div></section>";
            }

            $html .= "<div class='category-filter-empty text-sm text-[var(--color-text-muted)] py-6 text-center w-full' data-category-filter-empty hidden role='status' aria-live='polite'><span>" . sanitize($emptyLabel) . "</span></div>";
        }

        $html .= "</div>";

        if ($hasMoreCategories) {
            $viewAllLabel = (string)__('theme.header.view_all');
            $html .= "<div class='category-section__footer text-center pt-3 pb-4'><a href='{$allCategoriesUrl}' class='btn btn--ghost btn--sm'><span>{$viewAllLabel}</span><i class='fa-solid fa-arrow-right ml-1 text-xs'></i></a></div>";
        }

        return $html . "</section>";
    }

    public function renderLastPostCard(object $cat, int $catId): string
    {
        $lastThreadLabel = sanitize((string)__('theme.category.last_thread'));
        $lastThreadId = (int)($cat->last_thread_id ?? 0);
        $lastThreadTitle = localized_value((string)($cat->last_thread_title ?? ''));
        $lastThreadSlug = (string)($cat->last_thread_slug ?? ($lastThreadId > 0 ? (string)$lastThreadId : ''));
        $lastThreadAuthor = trim((string)($cat->last_post_author ?? ''));

        if ($lastThreadId === 0 && function_exists('app') && app()->has(\App\Domain\Repositories\ThreadRepositoryInterface::class)) {
            try {
                $thRepo = app(\App\Domain\Repositories\ThreadRepositoryInterface::class);
                $latestTh = method_exists($thRepo, 'findByCategory')
                    ? $thRepo->findByCategory($catId, 1)
                    : $thRepo->findBy(['category_id' => $catId], ['created_at' => 'DESC'], 1);
                if (!empty($latestTh[0])) {
                    $tObj = $latestTh[0];
                    $lastThreadId = (int)($tObj->id ?? 0);
                    $lastThreadTitle = localized_value((string)($tObj->title ?? ''));
                    $lastThreadSlug = (string)($tObj->slug ?? (string)$lastThreadId);
                    $lastThreadAuthor = trim((string)($tObj->author_name ?? ($tObj->username ?? '')));
                    $tUserId = (int)($tObj->user_id ?? 0);
                    if ($lastThreadAuthor === '' && $tUserId > 0 && app()->has(\App\Domain\Repositories\UserRepositoryInterface::class)) {
                        $uObj = app(\App\Domain\Repositories\UserRepositoryInterface::class)->find($tUserId);
                        if ($uObj !== null) {
                            $lastThreadAuthor = trim((string)($uObj->username ?? ''));
                        }
                    }
                }
            } catch (\Throwable) {
                $lastThreadId = 0;
            }
        }

        if ($lastThreadId <= 0) {
            return '';
        }

        $lastThreadUrl = route('threads.show', ['slug' => $lastThreadSlug !== '' ? $lastThreadSlug : (string)$lastThreadId, 'id' => (string)$lastThreadId]);
        $safeLastTitle = sanitize($lastThreadTitle !== '' ? $lastThreadTitle : $lastThreadLabel);
        $safeLastAuthor = sanitize($lastThreadAuthor !== '' ? $lastThreadAuthor : (string)__('threads.anonymous_author'));

        return "<div class='forum-row__last-post category-card__last-post'><div class='forum-row__last-post-card'><div class='forum-row__last-post-icon'><i class='fa-solid fa-fire text-amber-500'></i></div><div class='forum-row__last-post-info'><a href='{$lastThreadUrl}' class='forum-row__last-post-title' title='{$safeLastTitle}'>{$safeLastTitle}</a><span class='forum-row__last-post-meta'>{$safeLastAuthor}</span></div></div></div>";
    }

    private function formatCountBadge(int $count): string
    {
        return $count === 1
            ? (string)__('components.category_list.count_single', ['count' => (string)$count])
            : (string)__('components.category_list.count_multiple', ['count' => (string)$count]);
    }
}
