<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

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

        $html = "<section class='panel thread-section' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-comments'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <span class='badge badge--secondary'>{$totalCount} {$topicsLabel}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' data-collapse-storage='collapse_{$bodyId}' aria-expanded='true' aria-label='{$title}'>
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
                $threadTitle = $this->sanitize((string)($thread->title ?? ''));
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
}
