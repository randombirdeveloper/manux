<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Services\TextPresenter;
use App\View\Components\AbstractComponent;

class ThreadListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-list';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'message-square';
    }

    public function getDefaultProps(): array
    {
        return [
            'limit' => 10,
            'category_id' => 0,
            'title' => '',
            'exclude_pinned' => false,
            'sort' => 'recent',
            'show_filters' => true,
            'presentation' => 'default',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'limit' => 'number',
            'category_id' => 'number',
            'title' => 'text',
            'exclude_pinned' => 'boolean',
            'sort' => 'select:recent,new,views,oldest',
            'show_filters' => 'boolean',
            'presentation' => 'select:default,discussion-index',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('tl_', false)));
        $bodyId = "threads-section-body-{$widgetId}";

        $defaultTitle = (string)__('components.forum.thread_list');
        $title = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $defaultTitle;

        $catId = (int)($p['category_id'] ?? 0);
        if ($catId === 0 && isset($slots['category'])) {
            $catId = (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0));
        }

        if (array_key_exists('threads', $slots)) {
            $threads = is_array($slots['threads']) ? $slots['threads'] : [];
            if (!isset($slots['pagination'])) {
                $limit = isset($p['limit']) ? max(1, (int)$p['limit']) : 10;
                if (count($threads) > $limit) {
                    $threads = array_slice($threads, 0, $limit);
                }
            }
        } else {
            $page = max(1, (int)($slots['pagination']['page'] ?? ($_GET['page'] ?? 1)));
            $limit = max(1, (int)($p['limit'] ?? 10));
            $offset = max(0, (int)($slots['pagination']['offset'] ?? (($page - 1) * $limit)));

            $provider = new \App\View\DataBinding\ThreadDataProvider();
            $params = [
                'limit' => $limit,
                'offset' => $offset,
                'sort' => (string)($p['sort'] ?? 'recent'),
                'enrich' => true,
            ];
            if ($catId > 0) {
                $params['category_id'] = $catId;
            }
            if (!empty($p['exclude_pinned'])) {
                $params['exclude_pinned'] = true;
            }
            if (!empty($slots['selectedPrefixId'])) {
                $params['prefix_id'] = (int)$slots['selectedPrefixId'];
            }
            $threads = $provider->getData($params);
        }

        $prefixes = $slots['prefixes'] ?? [];
        $selectedPrefixId = (int)($slots['selectedPrefixId'] ?? ($_GET['prefix'] ?? 0));
        $cat = $slots['category'] ?? null;
        $catSlug = is_object($cat) ? (string)($cat->slug ?? '') : (string)($cat['slug'] ?? '');
        $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $catBaseUrl = function_exists('route') && $catSlug !== ''
            ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId])
            : ($catSlug !== '' && function_exists('url') ? url('/category/' . $catSlug) : '');

        $noThreadsMsg = (string)__('components.forum.no_threads');
        $topicsLabel = (string)__('admin.nav.topics');
        $totalCount = isset($slots['pagination']['total']) ? (int)$slots['pagination']['total'] : count($threads);

        $presentation = (string)($p['presentation'] ?? 'default');
        if ($presentation === 'discussion-index') {
            return $this->renderDiscussionIndex(
                $p,
                $slots,
                $threads,
                $prefixes,
                $widgetId,
                $cat,
                $catBaseUrl,
                $selectedPrefixId,
                $totalCount
            );
        }

        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $contextKey = $catId > 0 ? "cat_{$catId}" : 'home';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        $html = "<section class='panel thread-section forum-card' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-comments'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <span class='badge badge--secondary'>{$totalCount} {$topicsLabel}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>";

        if (!empty($p['show_filters']) && !empty($prefixes) && $catBaseUrl !== '') {
            $html .= "<div class='filter-toolbar'>";
            $allActive = $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline';
            $allLabel = htmlspecialchars((string)__('notifications.center.filter_all'));
            $html .= "<a href='{$catBaseUrl}' class='btn btn--sm {$allActive}'>{$allLabel}</a>";
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = htmlspecialchars(is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? ''));
                $isActive = $selectedPrefixId === $pId ? 'btn--primary' : 'btn--outline';
                $prefixUrl = htmlspecialchars($catBaseUrl . '?prefix=' . $pId);
                $html .= "<a href='{$prefixUrl}' class='btn btn--sm {$isActive}'><i class='fa-solid fa-tag mr-1 text-[10px]'></i>{$pName}</a>";
            }
            $html .= "</div>";
        }

        if (empty($threads)) {
            $html .= "<div id='{$bodyId}' class='profile-thread-list w-full'><p class='text-muted p-6 text-center text-sm'>{$noThreadsMsg}</p></div>";
        } else {
            $html .= "<div id='{$bodyId}' class='profile-thread-list w-full'>";
            foreach ($threads as $thread) {
                $threadTitle = TextPresenter::normalizeTitle((string)($thread->title ?? ''));
                $threadId = (int)($thread->id ?? 0);
                $views = (int)($thread->views ?? 0);
                $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
                $createdAt = $this->sanitize(substr((string)($thread->created_at ?? ''), 0, 10));
                $authorName = $this->sanitize((string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user'))));
                $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
                $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                $prefixName = !empty($thread->prefix_name) ? $this->sanitize((string)$thread->prefix_name) : null;
                $isPinned = !empty($thread->is_pinned);
                $isLocked = !empty($thread->is_locked);
                $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);

                $threadUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : '/threads/' . $threadId;

                $avatarMarkup = $authorAvatar !== ''
                    ? "<img src='" . htmlspecialchars($authorAvatar) . "' alt='{$authorName}' class='thread-card__avatar' />"
                    : "<span class='avatar-fallback avatar-fallback--md'>{$initials}</span>";

                $pinnedBadge = $isPinned ? "<span class='badge badge--primary text-[10px]'><i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "</span>" : "";
                $solvedBadge = $isSolved ? "<span class='badge badge--success text-[10px]'><i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "</span>" : "";
                $lockedBadge = $isLocked ? "<span class='badge badge--warning text-[10px]'><i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('theme.thread.locked')) . "</span>" : "";
                $prefixBadge = $prefixName !== null ? "<span class='badge badge--outline text-[10px]'>{$prefixName}</span>" : "";

                $html .= "<div class='thread-card " . ($isPinned ? 'thread-card--pinned' : '') . "'>
                    <div class='thread-card__body'>
                        {$avatarMarkup}
                        <div class='thread-card__content'>
                            <div class='thread-card__header'>
                                {$pinnedBadge}
                                {$prefixBadge}
                                <h3 class='thread-card__title'>
                                    <a href='{$threadUrl}'>{$threadTitle}</a>
                                </h3>
                                {$solvedBadge}
                                {$lockedBadge}
                            </div>
                            <div class='thread-card__meta'>
                                <span>{$authorName}</span>
                                <span>&bull;</span>
                                <span>{$createdAt}</span>
                            </div>
                        </div>
                    </div>
                    <div class='thread-card__stats'>
                        <div class='thread-card__replies'>
                            <span class='thread-card__replies-count'>{$replyCount}</span> " . htmlspecialchars((string)__('messages.replies')) . "
                        </div>
                        <span class='thread-card__views-badge'>
                            <i class='fa-solid fa-eye text-primary'></i>
                            <span>{$views}</span>
                        </span>
                    </div>
                </div>";
            }
            $html .= "</div>";
        }

        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)($slots['pagination']['page'] ?? 1);
            $totalPages = (int)($slots['pagination']['totalPages'] ?? 1);
            $queryArgs = [];
            if ($selectedPrefixId > 0) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            $navLabel = htmlspecialchars((string)__('admin.nav.topics'));
            $prevLabel = htmlspecialchars((string)__('messages.previous'));
            $nextLabel = htmlspecialchars((string)__('messages.next'));

            $html .= "<nav class='pagination-nav' aria-label='{$navLabel}'>";
            if ($curPage > 1) {
                $prevUrl = htmlspecialchars($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage - 1])));
                $html .= "<a href='{$prevUrl}' class='btn btn--sm btn--outline'><i class='fa-solid fa-chevron-left mr-1'></i>{$prevLabel}</a>";
            }
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $pUrl = htmlspecialchars($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $pNum])));
                    $btnClass = $pNum === $curPage ? 'btn--primary' : 'btn--outline';
                    $html .= "<a href='{$pUrl}' class='btn btn--sm {$btnClass}'>{$pNum}</a>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<span class='text-xs text-muted px-1'>&hellip;</span>";
                }
            }
            if ($curPage < $totalPages) {
                $nextUrl = htmlspecialchars($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage + 1])));
                $html .= "<a href='{$nextUrl}' class='btn btn--sm btn--outline'>{$nextLabel}<i class='fa-solid fa-chevron-right ml-1'></i></a>";
            }
            $html .= "</nav>";
        }

        if (!empty($slots['has_more_threads'])) {
            $curPage = max(1, (int)($slots['thread_page'] ?? ($slots['pagination']['page'] ?? 1)));
            $nextPage = $curPage + 1;
            $url = $catBaseUrl !== '' ? htmlspecialchars($catBaseUrl . '?page=' . $nextPage) : (function_exists('route') ? route('forum.index') . '?page=' . $nextPage : '/?page=' . $nextPage);
            $html .= "<div class='py-3 text-center text-xs text-muted' hx-get='{$url}' hx-trigger='revealed' hx-swap='outerHTML' hx-indicator='this' aria-live='polite'><span class='htmx-indicator'>" . $this->sanitize((string)__('messages.loading')) . "</span></div>";
        }

        $html .= "</section>";
        return $html;
    }

    private function renderDiscussionIndex(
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
        $createRoute = function_exists('route') ? route('threads.create') : '/threads/create';
        if ($cat !== null) {
            if ($catIdVal > 0) {
                $createRoute .= '?category_id=' . $catIdVal;
            }
        }
        $createUrl = $currentUserId > 0
            ? $createRoute
            : (function_exists('route') ? route('login') . '?return=' . urlencode($createRoute) : (function_exists('url') ? url('/login?return=' . urlencode($createRoute)) : '/login?return=' . urlencode($createRoute)));
        $newTopicText = (string)__('theme.discussions.new_topic');

        $searchUrl = function_exists('route') ? route('search.results') : (function_exists('url') ? url('/search') : '/search');
        $searchPlaceholder = (string)__('theme.discussions.search_placeholder');
        $filterToggleText = (string)__('theme.discussions.filters_toggle');
        $filterBtnLabel = (string)__('admin.common.filter');
        $viewModeLabel = (string)__('components.category_list.view_mode');

        $selectedSort = (string)($slots['selectedSort'] ?? ($_GET['sort'] ?? 'recent'));
        $selectedStatus = (string)($slots['selectedStatus'] ?? ($_GET['status'] ?? ''));

        $baseUrl = $catBaseUrl !== '' ? $catBaseUrl : (function_exists('route') ? route('threads.index') : (function_exists('url') ? url('/threads') : '/threads'));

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

        $sortSelect = "<select name='sort' class='form-select form-select--sm' aria-label='" . htmlspecialchars((string)__('theme.discussions.sort_label')) . "' onchange='this.form.submit()'>";
        foreach ($sortOptions as $sVal => $sLabel) {
            $sel = $selectedSort === $sVal ? " selected='selected'" : '';
            $sortSelect .= "<option value='{$sVal}'{$sel}>{$sLabel}</option>";
        }
        $sortSelect .= "</select>";

        $statusSelect = "<select name='status' class='form-select form-select--sm' aria-label='" . htmlspecialchars((string)__('theme.discussions.status_label')) . "' onchange='this.form.submit()'>";
        foreach ($statusOptions as $stVal => $stLabel) {
            $sel = $selectedStatus === $stVal ? " selected='selected'" : '';
            $statusSelect .= "<option value='{$stVal}'{$sel}>{$stLabel}</option>";
        }
        $statusSelect .= "</select>";

        $prefixSelect = '';
        if (!empty($prefixes)) {
            $prefixSelect = "<select name='prefix' class='form-select form-select--sm' aria-label='" . htmlspecialchars((string)__('admin.nav.topics')) . "' onchange='this.form.submit()'>";
            $allSel = $selectedPrefixId === 0 ? " selected='selected'" : '';
            $prefixSelect .= "<option value='0'{$allSel}>" . htmlspecialchars((string)__('theme.discussions.prefix_all')) . "</option>";
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = htmlspecialchars(is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? ''));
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
                    <noscript><button type='submit' class='btn btn--sm btn--secondary'>" . htmlspecialchars($filterBtnLabel) . "</button></noscript>
                </form>
                <div class='threads-view-mode-switcher' role='group' aria-label='" . htmlspecialchars($viewModeLabel) . "'>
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
            $html .= "<div class='empty-state py-12 text-center'>
                <div class='empty-state__icon'><i class='fa-regular fa-folder-open'></i></div>
                <div class='empty-state__title'>{$noThreadsFound}</div>
                <div class='empty-state__description'>{$createFirst}</div>
                <a href='{$createUrl}' class='btn btn--primary btn--sm mt-3'>
                    <i class='fa-solid fa-plus mr-1'></i>{$newTopicText}
                </a>
            </div>";
        } else {
            foreach ($threads as $thread) {
                $tId = (int)($thread->id ?? 0);
                $tTitle = (string)($thread->title ?? '');
                $tTitleSanitized = TextPresenter::normalizeTitle($tTitle);
                $tUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : '/threads/' . $tId;
                $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
                $views = (int)($thread->views ?? 0);
                $authorName = $this->sanitize((string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user'))));
                $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
                $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                $paletteIndex = (abs(crc32((string)$tId . $initials)) % 6) + 1;
                $avatarMarkup = $authorAvatar !== ''
                    ? "<img src='" . htmlspecialchars($authorAvatar) . "' alt='{$authorName}' class='discussion-row__avatar' />"
                    : "<span class='avatar-fallback avatar-fallback--md overview-avatar--palette-{$paletteIndex}'>{$initials}</span>";

                $isPinned = !empty($thread->is_pinned);
                $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);
                $isLocked = !empty($thread->is_locked);
                $prefixName = !empty($thread->prefix_name) ? $this->sanitize((string)$thread->prefix_name) : null;

                $catName = !empty($thread->category_name) ? $this->sanitize((string)$thread->category_name) : null;
                $catSlug = !empty($thread->category_slug) ? (string)$thread->category_slug : (string)($thread->category_id ?? '');
                $categoryMarkup = '';
                if ($catName !== null && $catName !== '') {
                    $catLinkUrl = $catSlug !== ''
                        ? (function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => (string)($thread->category_id ?? $catSlug)]) : '/category/' . $catSlug)
                        : '';
                    $categoryMarkup = $catLinkUrl !== ''
                        ? "<a href='{$catLinkUrl}' class='discussion-row__category'>{$catName}</a>"
                        : "<span class='discussion-row__category'>{$catName}</span>";
                }

                $createdAt = (string)($thread->created_at ?? '');
                $createdAtFormatted = function_exists('format_localized_date') ? format_localized_date($createdAt) : substr($createdAt, 0, 10);
                $lastAuthor = $this->sanitize((string)($thread->last_post_author ?? $authorName));
                $lastAt = (string)($thread->updated_at ?? $createdAt);
                $lastAtFormatted = function_exists('format_localized_date') ? format_localized_date($lastAt) : substr($lastAt, 0, 10);

                $badges = '';
                if ($isPinned) {
                    $badges .= "<span class='badge badge--primary text-[10px]'><i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "</span>";
                }
                if ($prefixName !== null) {
                    $badges .= "<span class='badge badge--outline text-[10px]'>{$prefixName}</span>";
                }
                if ($isSolved) {
                    $badges .= "<span class='badge badge--success text-[10px]'><i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "</span>";
                }
                if ($isLocked) {
                    $badges .= "<span class='badge badge--warning text-[10px]'><i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('theme.thread.locked')) . "</span>";
                }

                $metaItems = [];
                $metaItems[] = "<span class='discussion-row__author'>{$authorName}</span>";
                if ($categoryMarkup !== '') {
                    $metaItems[] = $categoryMarkup;
                }
                $metaItems[] = "<time class='discussion-row__date'>{$createdAtFormatted}</time>";
                $metaHtml = implode("<span class='discussion-row__meta-dot'>·</span>", $metaItems);

                $repliesLabel = htmlspecialchars((string)__('messages.replies'));
                $viewsLabel = htmlspecialchars((string)__('messages.views'));

                $html .= "<article class='discussion-row" . ($isPinned ? " discussion-row--pinned" : "") . "' data-thread-id='{$tId}'>
                    <div class='discussion-row__avatar-col'>
                        {$avatarMarkup}
                    </div>
                    <div class='discussion-row__main'>
                        <div class='discussion-row__header'>
                            {$badges}
                            <h3 class='discussion-row__title'>
                                <a href='{$tUrl}' title='{$tTitleSanitized}' class='discussion-row__title-link'>{$tTitleSanitized}</a>
                            </h3>
                        </div>
                        <div class='discussion-row__meta'>
                            {$metaHtml}
                        </div>
                        <div class='discussion-row__sub-stats'>
                            <span class='discussion-row__stat' title='{$repliesLabel}'>
                                <i class='fa-regular fa-comment mr-1 text-[11px]'></i><strong>{$replyCount}</strong> {$repliesLabel}
                            </span>
                            <span class='discussion-row__stat-dot'>·</span>
                            <span class='discussion-row__stat' title='{$viewsLabel}'>
                                <i class='fa-regular fa-eye mr-1 text-[11px]'></i>{$views} {$viewsLabel}
                            </span>
                            <span class='discussion-row__stat-dot'>·</span>
                            <span class='discussion-row__last-compact'>
                                <i class='fa-regular fa-clock mr-1 text-[11px]'></i>{$lastAuthor}, {$lastAtFormatted}
                            </span>
                        </div>
                    </div>
                    <div class='discussion-row__stats'>
                        <div class='discussion-row__metric discussion-row__metric--replies' title='{$repliesLabel}'>
                            <span class='discussion-row__metric-val'>{$replyCount}</span>
                            <span class='discussion-row__metric-lbl'>{$repliesLabel}</span>
                        </div>
                        <div class='discussion-row__metric discussion-row__metric--views' title='{$viewsLabel}'>
                            <span class='discussion-row__metric-val'>{$views}</span>
                            <span class='discussion-row__metric-lbl'>{$viewsLabel}</span>
                        </div>
                    </div>
                    <div class='discussion-row__last-post'>
                        <span class='discussion-row__last-author'>{$lastAuthor}</span>
                        <span class='discussion-row__last-date'>{$lastAtFormatted}</span>
                    </div>
                </article>";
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
                return htmlspecialchars($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . $query);
            };

            $navLabel = htmlspecialchars((string)__('theme.pagination.page'));
            $prevLabel = htmlspecialchars((string)__('theme.pagination.previous'));
            $nextLabel = htmlspecialchars((string)__('theme.pagination.next'));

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
