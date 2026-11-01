<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;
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

        $blocksHtml = '';
        if (!empty($communityCats)) {
            $blocksHtml .= $this->renderShowcaseBlock($communityCats, false, 'fa-solid fa-comments category-showcase__title-icon', $commTitle, $commDesc, $viewAllCommLabel, "{$widgetId}-community", "{$storageKey}-community", $showcaseTarget, $gridColsClass, $allCategoriesUrl, $viewModeLabel, $viewDoubleLabel, $viewSingleLabel, $doubleActive, $singleActive, $isDoubleStr, $isSingleStr, $collapseLabel, $expandLabel, $cardRenderer);
        }
        if (!empty($animeCats)) {
            $blocksHtml .= $this->renderShowcaseBlock($animeCats, true, 'fa-solid fa-fire category-showcase__title-icon category-showcase__title-icon--anime', $animeTitle, $animeDesc, $viewAllAnimeLabel, "{$widgetId}-anime", "{$storageKey}-anime", $showcaseTarget, $gridColsClass, $allCategoriesUrl, $viewModeLabel, $viewDoubleLabel, $viewSingleLabel, $doubleActive, $singleActive, $isDoubleStr, $isSingleStr, $collapseLabel, $expandLabel, $cardRenderer);
        }

        return FileLoader::capture('theme.default.block.forum.category_section', [
            'sectionMode' => 'showcase_wrap',
            'widgetId' => $widgetId,
            'blocksHtml' => $blocksHtml,
        ]);
    }

    private function renderShowcaseBlock(array $cats, bool $isAnime, string $iconClass, string $title, string $desc, string $viewAllLabel, string $blockId, string $storageKey, string $showcaseTarget, string $gridColsClass, string $allCategoriesUrl, string $viewModeLabel, string $viewDoubleLabel, string $viewSingleLabel, string $doubleActive, string $singleActive, string $isDoubleStr, string $isSingleStr, string $collapseLabel, string $expandLabel, Closure $cardRenderer): string
    {
        $badge = $this->formatCountBadge(count($cats));
        $cardsHtml = '';
        foreach ($cats as $cat) {
            $cardsHtml .= $cardRenderer($cat, $isAnime);
        }

        return FileLoader::capture('theme.default.block.forum.category_section', [
            'sectionMode' => 'showcase_block',
            'iconClass' => $iconClass,
            'title' => $title,
            'desc' => $desc,
            'viewModeLabel' => $viewModeLabel,
            'doubleActive' => $doubleActive,
            'singleActive' => $singleActive,
            'showcaseTarget' => $showcaseTarget,
            'isDoubleStr' => $isDoubleStr,
            'isSingleStr' => $isSingleStr,
            'viewDoubleLabel' => $viewDoubleLabel,
            'viewSingleLabel' => $viewSingleLabel,
            'badge' => $badge,
            'blockId' => $blockId,
            'storageKey' => $storageKey,
            'collapseLabel' => $collapseLabel,
            'expandLabel' => $expandLabel,
            'gridColsClass' => $gridColsClass,
            'cardsHtml' => $cardsHtml,
            'allCategoriesUrl' => $allCategoriesUrl,
            'viewAllLabel' => $viewAllLabel,
        ]);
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

        $sectionGroups = [];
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

            $cardsHtml = '';
            foreach ($sectionCategories as $cat) {
                $isAnimeVariant = ($cat->homepage_variant ?? 'standard') === 'anime' || $sectionKey === 'anime_titles';
                $cardsHtml .= $cardRenderer($cat, $isAnimeVariant);
            }

            $sectionGroups[] = [
                'safeSectionKey' => $safeSectionKey,
                'sectionClass' => $sectionClass,
                'sectionTitle' => sanitize($sectionTitle),
                'sectionDescription' => $sectionDescription !== '' ? sanitize($sectionDescription) : '',
                'sectionBadge' => $sectionBadge,
                'sectionBodyId' => $sectionBodyId,
                'sectionStorageKey' => $sectionStorageKey,
                'cardsHtml' => $cardsHtml,
            ];
        }

        return FileLoader::capture('theme.default.block.forum.category_section', [
            'sectionMode' => 'archive',
            'widgetId' => $widgetId,
            'bodyId' => $bodyId,
            'title' => $title,
            'viewModeLabel' => $viewModeLabel,
            'doubleActive' => $doubleActive,
            'singleActive' => $singleActive,
            'isDoubleStr' => $isDoubleStr,
            'isSingleStr' => $isSingleStr,
            'viewDoubleLabel' => $viewDoubleLabel,
            'viewSingleLabel' => $viewSingleLabel,
            'catsCountBadge' => $catsCountBadge,
            'storageKey' => $storageKey,
            'collapseLabel' => $collapseLabel,
            'expandLabel' => $expandLabel,
            'hasParentCategories' => !empty($parentCategories),
            'searchPlaceholder' => sanitize((string)__('components.category_list.search_placeholder')),
            'clearLabel' => sanitize((string)__('components.category_list.reset')),
            'filterAll' => sanitize((string)__('components.category_list.filter_all')),
            'filterCommunity' => sanitize((string)__('community_taxonomy.sections.community.name')),
            'filterTech' => sanitize((string)__('community_taxonomy.sections.technology.name')),
            'filterAnime' => sanitize((string)__('community_taxonomy.sections.anime_general.name')),
            'emptyLabel' => sanitize((string)__('components.category_list.empty')),
            'gridColsClass' => $gridColsClass,
            'sectionGroups' => $sectionGroups,
            'hasMoreCategories' => $hasMoreCategories,
            'allCategoriesUrl' => $allCategoriesUrl,
            'viewAllLabel' => (string)__('theme.header.view_all'),
        ]);
    }

    public function renderLastPostCard(object $cat, int $catId): string
    {
        $lastThreadLabel = sanitize((string)__('theme.category.last_thread'));
        $lastThreadId = (int)($cat->last_thread_id ?? 0);
        $lastThreadTitle = localized_value((string)($cat->last_thread_title ?? ''));
        $lastThreadSlug = (string)($cat->last_thread_slug ?? ($lastThreadId > 0 ? (string)$lastThreadId : ''));
        $lastThreadAuthor = trim((string)($cat->last_post_author ?? ''));

        $alreadyChecked = !empty($cat->has_checked_last_thread) || (isset($cat->threads_count) && (int)$cat->threads_count === 0);
        $appContainer = function_exists('app') ? app() : null;
        if ($lastThreadId === 0 && !$alreadyChecked && $appContainer !== null && $appContainer->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)) {
            try {
                $thRepo = $appContainer->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class);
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
                    if ($lastThreadAuthor === '' && $tUserId > 0 && $appContainer->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)) {
                        $uObj = $appContainer->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)->find($tUserId);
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

        $lastThreadUrl = function_exists('thread_url')
            ? thread_url(['id' => $lastThreadId, 'slug' => $lastThreadSlug, 'title' => $lastThreadTitle])
            : route('threads.show', ['slug' => $lastThreadSlug !== '' ? $lastThreadSlug : (string)$lastThreadId, 'id' => (string)$lastThreadId]);

        return FileLoader::capture('theme.default.block.forum.category_section', [
            'sectionMode' => 'last_post',
            'lastThreadUrl' => $lastThreadUrl,
            'safeLastTitle' => sanitize($lastThreadTitle !== '' ? $lastThreadTitle : $lastThreadLabel),
            'safeLastAuthor' => sanitize($lastThreadAuthor !== '' ? $lastThreadAuthor : (string)__('threads.anonymous_author')),
        ]);
    }

    private function formatCountBadge(int $count): string
    {
        return $count === 1
            ? (string)__('components.category_list.count_single', ['count' => (string)$count])
            : (string)__('components.category_list.count_multiple', ['count' => (string)$count]);
    }
}
