<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Services\TextPresenter;

class DiscussionIndexRenderer
{
    protected function sanitize(string $value): string
    {
        return TextPresenter::safeText($value);
    }

    public function render(
        array $p,
        array $slots,
        array $threads,
        array $prefixes,
        string $widgetId,
        mixed $cat,
        string $catBaseUrl,
        int $selectedPrefixId,
        int $totalCount
    ): string {
        $pageTitle = !empty($p['title']) ? $this->sanitize((string)$p['title']) : (string)__('theme.discussions.title');
        $topicsCountText = (string)__('theme.discussions.topics_count', ['count' => (string)$totalCount]);
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $discussionBodyId = "threads-discussion-body-{$widgetId}";
        $catIdVal = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $contextKey = $catIdVal > 0 ? "cat_{$catIdVal}" : 'threads';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        $currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : 0;
        $createRoute = route('threads.create');
        if ($cat !== null) {
            if ($catIdVal > 0) {
                $createRoute .= '?category_id=' . $catIdVal;
            }
        }
        $createUrl = $currentUserId > 0
            ? $createRoute
            : (route('login') . '?return_to=' . urlencode($createRoute));
        $newTopicText = (string)__('theme.discussions.new_topic');

        $searchUrl = route('search.results');
        $searchPlaceholder = (string)__('theme.discussions.search_placeholder');
        $filterToggleText = (string)__('theme.discussions.filters_toggle');
        $filterBtnLabel = (string)__('admin.common.filter');
        $viewModeLabel = (string)__('components.category_list.view_mode');

        $selectedSort = (string)($slots['selectedSort'] ?? ($_GET['sort'] ?? 'recent'));
        $selectedStatus = (string)($slots['selectedStatus'] ?? ($_GET['status'] ?? ''));

        $baseUrl = $catBaseUrl !== '' ? $catBaseUrl : route('threads.index');

        $sortOptions = [
            'recent' => (string)__('theme.discussions.sort_recent'),
            'oldest' => (string)__('theme.discussions.sort_oldest'),
            'views' => (string)__('theme.discussions.sort_views'),
        ];

        $statusOptions = [
            '' => (string)__('theme.discussions.status_all'),
            'pinned' => (string)__('theme.discussions.status_pinned'),
            'solved' => (string)__('theme.discussions.status_solved'),
            'locked' => (string)__('theme.discussions.status_locked'),
        ];

        $sortSelect = "<select name='sort' class='form-select form-select--sm' aria-label='" . sanitize((string)__('theme.discussions.sort_label')) . "' onchange='this.form.submit()'>";
        foreach ($sortOptions as $sVal => $sLabel) {
            $sel = $selectedSort === $sVal ? " selected='selected'" : '';
            $sortSelect .= "<option value='{$sVal}'{$sel}>{$sLabel}</option>";
        }
        $sortSelect .= "</select>";

        $statusSelect = "<select name='status' class='form-select form-select--sm' aria-label='" . sanitize((string)__('theme.discussions.status_label')) . "' onchange='this.form.submit()'>";
        foreach ($statusOptions as $stVal => $stLabel) {
            $sel = $selectedStatus === $stVal ? " selected='selected'" : '';
            $statusSelect .= "<option value='{$stVal}'{$sel}>{$stLabel}</option>";
        }
        $statusSelect .= "</select>";

        $prefixSelect = '';
        if (!empty($prefixes)) {
            $prefixSelect = "<select name='prefix' class='form-select form-select--sm' aria-label='" . sanitize((string)__('admin.nav.topics')) . "' onchange='this.form.submit()'>";
            $allSel = $selectedPrefixId === 0 ? " selected='selected'" : '';
            $prefixSelect .= "<option value='0'{$allSel}>" . sanitize((string)__('theme.discussions.prefix_all')) . "</option>";
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = sanitize(is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? ''));
                $pSel = $selectedPrefixId === $pId ? " selected='selected'" : '';
                $prefixSelect .= "<option value='{$pId}'{$pSel}>{$pName}</option>";
            }
            $prefixSelect .= "</select>";
        }

        $hiddenInputs = '';
        if ($cat !== null) {
            $catIdVal = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
            if ($catIdVal > 0) {
                $hiddenInputs .= "<input type='hidden' name='category_id' value='{$catIdVal}' />";
            }
        }

        $viewSingleLabel = (string)__('theme.discussions.view_single');
        $viewDoubleLabel = (string)__('theme.discussions.view_double');

        $html = "<section class='discussion-index-section w-full' id='widget-{$widgetId}'>";

        $html .= "<div class='discussion-header'>
            <div class='discussion-header__left'>
                <div class='discussion-header__icon-box' aria-hidden='true'>
                    <i class='fa-solid fa-comments'></i>
                </div>
                <h1 class='discussion-header__title'>{$pageTitle}</h1>
                <span class='badge badge--secondary discussion-header__count'>{$topicsCountText}</span>
            </div>
            <div class='discussion-header__right'>
                <a href='{$createUrl}' class='btn btn--primary btn--md discussion-header__btn'>
                    <i class='fa-solid fa-plus mr-1'></i><span>{$newTopicText}</span>
                </a>
            </div>
        </div>";

        $html .= "<div class='threads-toolbar'>
            <div class='threads-toolbar__search'>
                <form action='{$searchUrl}' method='GET' class='threads-search-form' role='search'>
                    <input type='search' name='q' class='form-input threads-search-input' placeholder='{$searchPlaceholder}' aria-label='{$searchPlaceholder}' required />
                    <button type='submit' class='btn btn--outline threads-search-btn' aria-label='{$searchPlaceholder}'>
                        <i class='fa-solid fa-magnifying-glass'></i>
                    </button>
                </form>
            </div>
            <div class='threads-toolbar__controls'>
                <button type='button' class='btn btn--outline btn--sm threads-toolbar__filter-toggle' data-threads-filter-toggle aria-expanded='false'>
                    <i class='fa-solid fa-sliders mr-1.5'></i><span>{$filterToggleText}</span>
                </button>
                <form action='{$baseUrl}' method='GET' class='threads-toolbar__filters' data-threads-filters>
                    {$hiddenInputs}
                    {$sortSelect}
                    {$statusSelect}
                    {$prefixSelect}
                    <noscript><button type='submit' class='btn btn--sm btn--secondary'>" . sanitize($filterBtnLabel) . "</button></noscript>
                </form>
                <div class='threads-view-mode-switcher' role='group' aria-label='" . sanitize($viewModeLabel) . "'>
                    <button type='button' class='btn btn--icon btn--sm view-mode-btn view-mode-btn--active' data-threads-view='single' aria-pressed='true' title='{$viewSingleLabel}' aria-label='{$viewSingleLabel}'>
                        <i class='fa-solid fa-bars'></i>
                    </button>
                    <button type='button' class='btn btn--icon btn--sm view-mode-btn' data-threads-view='double' aria-pressed='false' title='{$viewDoubleLabel}' aria-label='{$viewDoubleLabel}'>
                        <i class='fa-solid fa-table-columns'></i>
                    </button>
                </div>
                <button type='button' class='panel__collapse-btn' data-collapse-target='#{$discussionBodyId}' aria-controls='{$discussionBodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                    <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                </button>
            </div>
        </div>";

        $html .= "<div class='discussion-panel' id='{$discussionBodyId}'>
            <div class='discussion-list threads-panel--single' data-threads-list>";

        if (empty($threads)) {
            $noThreadsFound = (string)__('messages.no_threads_found');
            $createFirst = (string)__('theme.empty.create_first_thread');
            $html .= "<div class='p-4'>";
            $html .= render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-folder-open',
                'title' => $noThreadsFound,
                'message' => $createFirst,
                'actions' => [
                    [
                        'label' => $newTopicText,
                        'url' => $createUrl,
                        'class' => 'btn btn--primary btn--sm',
                        'icon' => 'fa-solid fa-plus',
                    ]
                ]
            ]);
            $html .= "</div>";
        } else {
            $rowRenderer = new DiscussionRowRenderer();
            foreach ($threads as $thread) {
                $html .= $rowRenderer->renderRow($thread);
            }
        }

        $html .= "</div></div>";

        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)($slots['pagination']['page'] ?? 1);
            $totalPages = (int)($slots['pagination']['totalPages'] ?? 1);
            $perPage = (int)($slots['pagination']['perPage'] ?? 20);
            $offset = (int)($slots['pagination']['offset'] ?? (($curPage - 1) * $perPage));
            $from = $totalCount > 0 ? $offset + 1 : 0;
            $to = min($totalCount, $offset + $perPage);

            $rangeText = (string)__('theme.discussions.range_info', [
                'total' => (string)$totalCount,
                'from' => (string)$from,
                'to' => (string)$to,
            ]);

            $queryArgs = [];
            if ($cat !== null) {
                $catIdVal = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
                if ($catIdVal > 0) {
                    $queryArgs['category_id'] = $catIdVal;
                }
            }
            if ($selectedPrefixId > 0) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            if ($selectedSort !== 'recent') {
                $queryArgs['sort'] = $selectedSort;
            }
            if ($selectedStatus !== '') {
                $queryArgs['status'] = $selectedStatus;
            }

            $buildPageUrl = static function (int $pNum) use ($baseUrl, $queryArgs): string {
                $args = array_merge($queryArgs, ['page' => $pNum]);
                $query = http_build_query($args);
                return sanitize($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . $query);
            };

            $navLabel = sanitize((string)__('theme.pagination.page'));
            $prevLabel = sanitize((string)__('theme.pagination.previous'));
            $nextLabel = sanitize((string)__('theme.pagination.next'));

            $html .= "<div class='discussion-pagination'>
                <div class='discussion-pagination__range'>{$rangeText}</div>
                <nav class='pagination-nav' aria-label='{$navLabel}'>
                    <ul class='pagination'>";

            if ($curPage > 1) {
                $html .= "<li class='page-item'><a href='{$buildPageUrl($curPage - 1)}' class='page-link' rel='prev' aria-label='{$prevLabel}'><i class='fa-solid fa-chevron-left'></i></a></li>";
            } else {
                $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'><i class='fa-solid fa-chevron-left'></i></span></li>";
            }

            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $isActive = $pNum === $curPage;
                    $html .= "<li class='page-item" . ($isActive ? " page-item--active' aria-current='page'" : "'") . "><a href='{$buildPageUrl($pNum)}' class='page-link'>{$pNum}</a></li>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'>&hellip;</span></li>";
                }
            }

            if ($curPage < $totalPages) {
                $html .= "<li class='page-item'><a href='{$buildPageUrl($curPage + 1)}' class='page-link' rel='next' aria-label='{$nextLabel}'><i class='fa-solid fa-chevron-right'></i></a></li>";
            } else {
                $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'><i class='fa-solid fa-chevron-right'></i></span></li>";
            }

            $html .= "</ul></nav></div>";
        }

        $html .= "</section>";
        return $html;
    }

}
