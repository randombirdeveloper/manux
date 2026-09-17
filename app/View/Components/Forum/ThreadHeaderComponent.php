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
        $createdAt = $this->sanitize($this->formatDisplayDate($createdAtRaw));
        $views = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
        $replies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        $isPinned = !empty(is_object($thread) ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $isSolved = !empty(is_object($thread) ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));

        $replyAvail = $slots['replyAvailability'] ?? [];
        $canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && (current_user_id() ?? 0) > 0);
        $isGuest = !empty($replyAvail['is_guest']) || ((current_user_id() ?? 0) <= 0);
        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));
        $loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

        $html = "<div class='thread-header-card'>
            <div class='thread-header-top'>
                <div class='thread-header-badges'>";

        if (!empty($p['show_badges'])) {
            if ($isPinned) {
                $pinnedText = sanitize((string)__('messages.pinned'));
                $html .= "<span class='thread-status-badge thread-status-badge--pinned'>
                    <i class='fa-solid fa-thumbtack text-[11px]' aria-hidden='true'></i><span>{$pinnedText}</span>
                </span>";
            }
            if ($isLocked) {
                $lockedText = sanitize((string)__('theme.thread.locked'));
                $html .= "<span class='thread-status-badge thread-status-badge--locked'>
                    <span class='thread-lock-icon' aria-hidden='true'><i class='fa-solid fa-lock'></i></span><span>{$lockedText}</span>
                </span>";
            }
            if ($isSolved) {
                $solvedText = sanitize((string)__('threads.solution_badge'));
                $html .= "<span class='thread-status-badge thread-status-badge--solved'>
                    <i class='fa-solid fa-check text-[11px]' aria-hidden='true'></i><span>{$solvedText}</span>
                </span>";
            }
        }

        $repliesLabel = sanitize((string)__('messages.replies'));
        $viewsLabel = sanitize((string)__('messages.views'));
        $roleHtml = $roleName !== '' ? "<span class='postbit__user-badge text-[11px] font-medium ml-1'>{$roleName}</span>" : '';

        $html .= "</div>
            </div>
            <h1 class='thread-header-title'>{$tTitle}</h1>
            <div class='thread-header-meta'>
                <span class='thread-header-meta__item thread-header-meta__author'>
                    <i class='fa-regular fa-user' aria-hidden='true'></i>
                    <span>{$authorName}</span>
                    {$roleHtml}
                </span>
                <span>&bull;</span>
                <time datetime='{$this->sanitize($createdAtRaw)}' class='thread-header-meta__item'>
                    <i class='fa-regular fa-calendar' aria-hidden='true'></i>
                    <span>{$createdAt}</span>
                </time>
                <span>&bull;</span>
                <span class='thread-header-meta__item'>
                    <i class='fa-regular fa-comments' aria-hidden='true'></i>
                    <span>{$replies} {$repliesLabel}</span>
                </span>
                <span>&bull;</span>
                <span class='thread-header-meta__item'>
                    <i class='fa-regular fa-eye' aria-hidden='true'></i>
                    <span>{$views} {$viewsLabel}</span>
                </span>
            </div>";

        $hasSearch = !empty($p['show_search']);
        $hasActions = !empty($p['show_actions']);

        if ($hasSearch || $hasActions) {
            $html .= "<div class='thread-toolbar'>";

            if ($hasSearch) {
                $searchAction = route('search.results');
                $searchPlaceholder = sanitize((string)__('threads.search_in_this_thread'));
                $searchBtnText = sanitize((string)__('search_engine.search_button'));
                $html .= "<form action='{$searchAction}' method='GET' class='thread-toolbar__search' role='search'>
                    <i class='fa-solid fa-magnifying-glass' aria-hidden='true'></i>
                    <input type='search' name='q' class='thread-toolbar__search-input' aria-label='{$searchPlaceholder}' placeholder='{$searchPlaceholder}' autocomplete='off' required />
                    <input type='hidden' name='scope' value='thread' />
                    <input type='hidden' name='thread_id' value='{$tId}' />
                    <button type='submit' class='btn thread-toolbar__search-button'>
                        {$searchBtnText}
                    </button>
                </form>";
            }

            if ($hasActions) {
                $shareText = sanitize((string)__('theme.thread.share'));
                $replyText = sanitize((string)__('messages.leave_reply'));

                $html .= "<div class='thread-header-actions'>";
                $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-action='share' data-url='{$this->sanitize($threadUrl)}' title='{$shareText}' aria-label='{$shareText}'>
                    <i class='fa-solid fa-share-nodes text-xs' aria-hidden='true'></i><span>{$shareText}</span>
                </button>";

                if (!$isLocked) {
                    if ($canReply) {
                        $html .= "<a href='#reply-editor' class='btn btn--primary thread-toolbar__action'>
                            <i class='fa-solid fa-reply text-xs' aria-hidden='true'></i><span>{$replyText}</span>
                        </a>";
                    } elseif ($isGuest) {
                        $html .= "<a href='{$this->sanitize($loginUrl)}' class='btn btn--primary thread-toolbar__action'>
                            <i class='fa-solid fa-reply text-xs' aria-hidden='true'></i><span>{$replyText}</span>
                        </a>";
                    }
                }
                $html .= "</div>";
            }

            $html .= "</div>";
        }

        $html .= "</div>";

        return $html;
    }

    private function formatDisplayDate(string $rawDate): string
    {
        if ($rawDate === '') {
            return '';
        }
        if (function_exists('format_localized_date')) {
            return format_localized_date($rawDate);
        }
        return substr($rawDate, 0, 10);
    }
}
