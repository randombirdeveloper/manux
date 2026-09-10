<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class ThreadHeaderComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-header';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'heading';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_badges' => true,
            'show_actions' => true,
            'show_search' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_badges' => 'boolean',
            'show_actions' => 'boolean',
            'show_search' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $slots['thread'] ?? null;
        if ($thread === null) {
            return '';
        }

        $p = $this->mergeProps($props);
        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $tTitle = $this->sanitize(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? ''));

        $anonFallback = (string)__('threads.anonymous_author');
        $authorName = $this->sanitize(is_object($thread)
            ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback))
            : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback)));

        $roleName = $this->sanitize(is_object($thread)
            ? (string)($thread->role_name ?? '')
            : (string)($thread['role_name'] ?? ''));

        $createdAtRaw = (string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
        $createdAt = $this->sanitize(substr($createdAtRaw, 0, 10));
        $views = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
        $replies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        $isPinned = !empty(is_object($thread) ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $isSolved = !empty(is_object($thread) ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));

        $replyAvail = $slots['replyAvailability'] ?? [];
        $canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && (current_user_id() ?? 0) > 0);
        $isGuest = !empty($replyAvail['is_guest']) || ((current_user_id() ?? 0) <= 0);
        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}"));
        $loginUrl = (string)($replyAvail['login_url'] ?? ((function_exists('route') ? route('login') : '/login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

        $category = $slots['category'] ?? null;
        $categoryHtml = '';
        if ($category !== null) {
            $catName = $this->sanitize(is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? ''));
            $catSlug = $this->sanitize(is_object($category) ? (string)($category->slug ?? '') : (string)($category['slug'] ?? ''));
            $catId = is_object($category) ? (int)($category->id ?? 0) : (int)($category['id'] ?? 0);
            $catUrl = function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]) : "/category/{$catSlug}";
            if ($catName !== '') {
                $categoryHtml = "<span>&bull;</span>
                <a href='{$catUrl}' class='thread-header-meta__item hover:text-primary inline-flex items-center gap-1'>
                    <i class='fa-solid fa-folder text-warning text-[11px]' aria-hidden='true'></i>
                    <span>{$catName}</span>
                </a>";
            }
        }

        $html = "<div class='thread-header-card card p-6 mb-6 w-full'>
            <div class='thread-header-top flex items-start justify-between flex-wrap gap-4 mb-3'>
                <div class='thread-header-badges flex items-center gap-2 flex-wrap'>";

        if (!empty($p['show_badges'])) {
            if ($isPinned) {
                $pinnedText = htmlspecialchars((string)__('messages.pinned'));
                $html .= "<span class='badge badge--primary text-xs font-semibold'>
                    <i class='fa-solid fa-thumbtack mr-1' aria-hidden='true'></i>{$pinnedText}
                </span>";
            }
            if ($isSolved) {
                $solvedText = htmlspecialchars((string)__('threads.solution_badge'));
                $html .= "<span class='badge badge--success text-xs font-semibold'>
                    <i class='fa-solid fa-check mr-1' aria-hidden='true'></i>{$solvedText}
                </span>";
            }
            if ($isLocked) {
                $lockedText = htmlspecialchars((string)__('theme.thread.locked'));
                $html .= "<span class='badge badge--warning text-xs font-semibold'>
                    <i class='fa-solid fa-lock mr-1' aria-hidden='true'></i>{$lockedText}
                </span>";
            }
        }

        $html .= "</div>";

        if (!empty($p['show_actions'])) {
            $shareText = htmlspecialchars((string)__('theme.thread.share'));
            $replyText = htmlspecialchars((string)__('messages.leave_reply'));

            $html .= "<div class='thread-header-actions flex items-center gap-2'>
                <button type='button' class='btn btn--ghost btn--sm' data-action='share' data-url='{$this->sanitize($threadUrl)}' title='{$shareText}' aria-label='{$shareText}'>
                    <i class='fa-solid fa-share-nodes mr-1.5' aria-hidden='true'></i><span>{$shareText}</span>
                </button>";

            if (!$isLocked) {
                if ($canReply) {
                    $html .= "<a href='#reply-editor' class='btn btn--primary btn--sm'>
                        <i class='fa-solid fa-reply mr-1.5' aria-hidden='true'></i><span>{$replyText}</span>
                    </a>";
                } elseif ($isGuest) {
                    $html .= "<a href='{$this->sanitize($loginUrl)}' class='btn btn--primary btn--sm'>
                        <i class='fa-solid fa-reply mr-1.5' aria-hidden='true'></i><span>{$replyText}</span>
                    </a>";
                }
            }

            $html .= "</div>";
        }

        $repliesLabel = htmlspecialchars((string)__('messages.replies'));
        $viewsLabel = htmlspecialchars((string)__('messages.views'));
        $roleHtml = $roleName !== '' ? "<span class='postbit__user-badge text-[11px] font-medium ml-1'>{$roleName}</span>" : '';

        $html .= "</div>
            <h1 class='thread-header-title text-2xl lg:text-[30px] font-bold text-white tracking-tight leading-snug m-0 break-words'>{$tTitle}</h1>
            <div class='thread-header-meta flex items-center gap-3 text-xs text-dark-muted flex-wrap mt-3'>
                <span class='thread-header-meta__item font-medium text-white inline-flex items-center gap-1.5'>
                    <i class='fa-regular fa-user text-primary' aria-hidden='true'></i>
                    <span>{$authorName}</span>
                    {$roleHtml}
                </span>
                {$categoryHtml}
                <span>&bull;</span>
                <time datetime='{$createdAt}' class='thread-header-meta__item inline-flex items-center gap-1'>
                    <i class='fa-regular fa-calendar text-primary' aria-hidden='true'></i>
                    <span>{$createdAt}</span>
                </time>
                <span>&bull;</span>
                <span class='thread-header-meta__item inline-flex items-center gap-1'>
                    <i class='fa-regular fa-comments text-primary' aria-hidden='true'></i>
                    <span>{$replies} {$repliesLabel}</span>
                </span>
                <span>&bull;</span>
                <span class='thread-header-meta__item inline-flex items-center gap-1'>
                    <i class='fa-regular fa-eye text-primary' aria-hidden='true'></i>
                    <span>{$views} {$viewsLabel}</span>
                </span>
            </div>";

        if (!empty($p['show_search'])) {
            $searchAction = function_exists('url') ? url('/search') : '/search';
            $searchPlaceholder = htmlspecialchars((string)__('threads.search_in_thread'));
            $html .= "<div class='thread-toolbar mt-4 pt-4 border-t border-white/10 flex items-center justify-between gap-3 flex-wrap'>
                <form action='{$searchAction}' method='GET' class='thread-toolbar__search flex-1 w-full max-w-md relative' role='search'>
                    <i class='fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs' aria-hidden='true'></i>
                    <input type='search' name='q' class='form-control pl-9 pr-8 text-xs h-9 w-full rounded-lg bg-surface-elevated border border-white/10 text-white placeholder:text-muted' placeholder='{$searchPlaceholder}' autocomplete='off' />
                </form>
            </div>";
        }

        $html .= "</div>";
        return $html;
    }
}
