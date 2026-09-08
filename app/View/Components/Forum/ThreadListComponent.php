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

        $threads = $slots['threads'] ?? [];
        if (empty($threads) || $catId > 0 || !empty($p['exclude_pinned'])) {
            $provider = new \App\View\DataBinding\ThreadDataProvider();
            $params = [
                'limit' => max(1, (int)($p['limit'] ?? 10)),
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
        } else {
            if (!isset($slots['pagination'])) {
                $limit = isset($p['limit']) ? max(1, (int)$p['limit']) : 10;
                if (count($threads) > $limit) {
                    $threads = array_slice($threads, 0, $limit);
                }
            }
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

        $html = "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-6 shadow-xl mb-6 w-full'>
            <div class='flex items-center justify-between mb-5'>
                <h2 class='text-2xl font-bold flex items-center gap-3 m-0 text-white tracking-tight'>
                    <div class='w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm'>
                        <i class='fa-solid fa-comments'></i>
                    </div>
                    <span>{$title}</span>
                </h2>
                <div class='flex items-center gap-2.5'>
                    <span class='text-xs font-semibold px-2.5 py-1 rounded-full bg-white/5 border border-white/5 text-dark-muted'>" . (isset($slots['pagination']['total']) ? (int)$slots['pagination']['total'] : count($threads)) . " {$topicsLabel}</span>
                    <button type='button' class='p-1.5 text-dark-muted hover:text-white rounded-lg hover:bg-white/5 transition-colors cursor-pointer' data-collapse-target='#{$bodyId}' data-collapse-storage='collapse_{$bodyId}' aria-expanded='true' aria-label='{$title}'>
                        <i class='fa-solid fa-chevron-up text-xs transition-transform duration-200'></i>
                    </button>
                </div>
            </div>";

        if (!empty($prefixes) && $catBaseUrl !== '') {
            $html .= "<div class='flex items-center gap-2 flex-wrap pb-1 mb-4'>";
            $allActive = $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline';
            $allLabel = htmlspecialchars((string)__('notifications.center.filter_all'));
            $html .= "<a href='{$catBaseUrl}' class='btn btn--sm {$allActive}'>{$allLabel}</a>";
            foreach ($prefixes as $p) {
                $pId = is_object($p) ? (int)($p->id ?? 0) : (int)($p['id'] ?? 0);
                $pName = htmlspecialchars(is_object($p) ? (string)($p->name ?? '') : (string)($p['name'] ?? ''));
                $isActive = $selectedPrefixId === $pId ? 'btn--primary' : 'btn--outline';
                $prefixUrl = htmlspecialchars($catBaseUrl . '?prefix=' . $pId);
                $html .= "<a href='{$prefixUrl}' class='btn btn--sm {$isActive}'><i class='fa-solid fa-tag mr-1 text-[10px]'></i>{$pName}</a>";
            }
            $html .= "</div>";
        }

        if (empty($threads)) {
            $html .= "<div id='{$bodyId}' class='flex flex-col gap-3 w-full transition-all duration-200'><p class='text-dark-muted p-6 text-center text-sm'>{$noThreadsMsg}</p></div>";
        } else {
            $html .= "<div id='{$bodyId}' class='flex flex-col gap-3 w-full transition-all duration-200'>";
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
                    ? "<img src='" . htmlspecialchars($authorAvatar) . "' alt='{$authorName}' class='w-10 h-10 rounded-xl object-cover border border-white/10 shrink-0' />"
                    : "<div class='postbit__avatar-fallback w-10 h-10 text-sm rounded-xl shrink-0'>{$initials}</div>";

                $html .= "<div class='group bg-white/[0.03] hover:bg-white/[0.06] border border-white/[0.06] hover:border-brand-500/15 rounded-xl p-4 flex items-center justify-between gap-4 w-full transition-all duration-200 shadow-sm hover:shadow-md'>
                    <div class='flex items-center gap-3.5 min-w-0 flex-1'>
                        {$avatarMarkup}
                        <div class='min-w-0 flex-1'>
                            <div class='flex items-center gap-1.5 flex-wrap mb-1'>";

                if ($isPinned) {
                    $html .= "<span class='badge badge--primary text-[10px] font-bold px-1.5 py-0.5'>
                        <i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "
                    </span>";
                }
                if ($prefixName !== null) {
                    $html .= "<span class='prefix-badge text-[10px] font-semibold px-2 py-0.5 rounded bg-white/10 text-white'>{$prefixName}</span>";
                }
                if ($isSolved) {
                    $html .= "<span class='badge badge--success text-[10px] px-1.5 py-0.5'><i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "</span>";
                }
                if ($isLocked) {
                    $html .= "<span class='badge badge--warning text-[10px] px-1.5 py-0.5'><i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('admin.common.locked')) . "</span>";
                }

                $html .= "</div>
                            <h3 class='text-base font-bold mb-1 leading-snug truncate m-0'>
                                <a href='{$threadUrl}' class='text-white hover:text-brand-500 transition-colors'>{$threadTitle}</a>
                            </h3>
                            <div class='flex items-center gap-2 text-xs text-dark-muted'>
                                <span class='font-medium text-white'>{$authorName}</span>
                                <span>&bull;</span>
                                <span>{$createdAt}</span>
                            </div>
                        </div>
                    </div>
                    <div class='flex items-center gap-3 text-xs text-dark-muted shrink-0'>
                        <div class='text-right'>
                            <span class='font-bold text-white'>{$replyCount}</span> " . htmlspecialchars((string)__('messages.replies')) . "
                        </div>
                        <span class='inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-lg bg-white/5 border border-white/10 text-dark-muted group-hover:text-white transition-colors'>
                            <i class='fa-solid fa-eye text-[11px] text-brand-500'></i>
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

            $html .= "<nav class='flex items-center justify-center gap-2 py-4' aria-label='{$navLabel}'>";
            if ($curPage > 1) {
                $prevUrl = htmlspecialchars($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage - 1])));
                $html .= "<a href='{$prevUrl}' class='btn btn--sm btn--outline'><i class='fa-solid fa-chevron-left mr-1'></i>{$prevLabel}</a>";
            }
            for ($p = 1; $p <= $totalPages; $p++) {
                if ($p === 1 || $p === $totalPages || abs($p - $curPage) <= 2) {
                    $pUrl = htmlspecialchars($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $p])));
                    $btnClass = $p === $curPage ? 'btn--primary' : 'btn--outline';
                    $html .= "<a href='{$pUrl}' class='btn btn--sm {$btnClass}'>{$p}</a>";
                } elseif (abs($p - $curPage) === 3) {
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

        $html .= "</div>";
        return $html;
    }
}
