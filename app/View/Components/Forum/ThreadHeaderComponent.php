<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\UploadPathConfig;
use App\View\AvatarIdentityResolver;
use App\View\Components\AbstractComponent;

final class ThreadHeaderComponent extends AbstractComponent
{
    private ThreadHeaderToolbarRenderer $toolbarRenderer;

    public function __construct()
    {
        $this->toolbarRenderer = new ThreadHeaderToolbarRenderer();
    }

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
        $tTitle = $this->sanitize(localized_value(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? '')));

        $anonFallback = (string)__('threads.anonymous_author');
        $authorName = $this->sanitize(is_object($thread)
            ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback))
            : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback)));

        $authorId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $rawAvatar = (string)(is_object($thread)
            ? ($thread->author_avatar ?? ($thread->avatar ?? ''))
            : ($thread['author_avatar'] ?? ($thread['avatar'] ?? '')));
        $avatarUrl = $rawAvatar !== '' ? UploadPathConfig::getAvatarUrl($rawAvatar) : '';

        $authorUrl = ($authorId > 0 && function_exists('route'))
            ? $this->sanitize(route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId]))
            : '#';

        $roleName = $this->sanitize(is_object($thread)
            ? (string)($thread->role_name ?? '')
            : (string)($thread['role_name'] ?? ''));

        $membersFallback = (string)__('components.navbar.members');
        $showRole = $roleName !== '' && $roleName !== $membersFallback;

        $createdAtRaw = (string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
        $createdAt = $this->sanitize($this->formatDisplayDate($createdAtRaw));
        $views = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
        $replies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        $isPinned = !empty(is_object($thread) ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $isSolved = !empty(is_object($thread) ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));

        $category = $slots['category'] ?? null;
        $categoryName = '';
        $categoryUrl = '#';
        $categoryColor = 'var(--color-primary)';
        if ($category !== null) {
            $catId = is_object($category) ? ($category->id ?? 0) : ($category['id'] ?? 0);
            $rawCategoryName = is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? '');
            $categoryName = $this->sanitize(localized_value($rawCategoryName));
            $categoryColor = $this->sanitize(is_object($category) ? (string)($category->color ?? 'var(--color-primary)') : (string)($category['color'] ?? 'var(--color-primary)'));
            if ($catId > 0 && function_exists('route')) {
                $categoryUrl = $this->sanitize(route('categories.show', ['id' => $catId]));
            }
        }

        $replyAvail = $slots['replyAvailability'] ?? [];
        $canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && (current_user_id() ?? 0) > 0);
        $isGuest = !empty($replyAvail['is_guest']) || ((current_user_id() ?? 0) <= 0);
        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));
        $loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

        $html = "<div class='thread-header-card'>
            <div class='thread-header-accent' aria-hidden='true'></div>
            <div class='thread-header-top'>
                <div class='thread-header-badges'>";

        if ($categoryName !== '') {
            $html .= "<a href='{$categoryUrl}' class='thread-category-badge' style='--cat-accent: {$categoryColor};'>
                <span class='thread-category-badge__dot'></span>
                <span>{$categoryName}</span>
            </a>";
        }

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
        $roleHtml = $showRole ? "<span class='postbit__user-badge text-[11px] font-medium ml-1'>{$roleName}</span>" : '';
        $authorAvatarHtml = $this->renderAuthorAvatar($authorName, $avatarUrl, $authorId);

        if ($authorId > 0 && $authorUrl !== '#') {
            $authorHtml = "<a href='{$authorUrl}' class='thread-header-meta__item thread-header-meta__author' data-user-card-hover data-user-id='{$authorId}'>
                {$authorAvatarHtml}
                <span class='font-semibold'>{$authorName}</span>
                {$roleHtml}
            </a>";
        } else {
            $authorHtml = "<span class='thread-header-meta__item thread-header-meta__author'>
                {$authorAvatarHtml}
                <span class='font-semibold'>{$authorName}</span>
                {$roleHtml}
            </span>";
        }

        $html .= "</div>
            </div>
            <h1 class='thread-header-title'>{$tTitle}</h1>
            <div class='thread-header-meta'>
                {$authorHtml}
                <span class='thread-header-meta__sep' aria-hidden='true'>&bull;</span>
                <time datetime='{$this->sanitize($createdAtRaw)}' class='thread-header-meta__item'>
                    <i class='fa-regular fa-calendar' aria-hidden='true'></i>
                    <span>{$createdAt}</span>
                </time>
                <span class='thread-header-meta__sep' aria-hidden='true'>&bull;</span>
                <span class='thread-header-meta__item'>
                    <i class='fa-regular fa-comments' aria-hidden='true'></i>
                    <span>{$replies} {$repliesLabel}</span>
                </span>
                <span class='thread-header-meta__sep' aria-hidden='true'>&bull;</span>
                <span class='thread-header-meta__item'>
                    <i class='fa-regular fa-eye' aria-hidden='true'></i>
                    <span>{$views} {$viewsLabel}</span>
                </span>
            </div>";

        $currentUserId = (current_user_id() ?? 0);
        $isSubscribed = $this->resolveSubscribed($slots, $currentUserId, $tId);

        $html .= $this->toolbarRenderer->renderToolbar(
            $tId,
            $tTitle,
            $threadUrl,
            $loginUrl,
            $isLocked,
            $canReply,
            $isGuest,
            $currentUserId,
            $isSubscribed,
            !empty($p['show_search']),
            !empty($p['show_actions']),
            $slots,
            $thread
        );

        $html .= "</div>";

        return $html;
    }

    private function renderAuthorAvatar(string $authorName, string $avatarUrl, int $authorId): string
    {
        if (function_exists('load_partial')) {
            ob_start();
            load_partial('avatar', [
                'username' => $authorName,
                'avatarUrl' => $avatarUrl,
                'userId' => $authorId,
                'size' => 28,
                'loading' => 'eager',
                'class' => 'thread-header-author-avatar-wrap',
            ]);
            return (string)ob_get_clean();
        }

        $initials = AvatarIdentityResolver::resolveInitials($authorName);
        $paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($authorName, $authorId);
        return "<div class='user-avatar-wrap thread-header-author-avatar-wrap' style='--avatar-size: 28px;' data-user-avatar><div class='user-avatar-fallback avatar-fallback avatar-fallback--palette-{$paletteIndex}' data-avatar-fallback aria-hidden='true'>{$initials}</div></div>";
    }

    private function resolveSubscribed(array $slots, int $currentUserId, int $threadId): bool
    {
        if ($currentUserId <= 0 || $threadId <= 0) {
            return false;
        }

        if (isset($slots['isSubscribed'])) {
            return (bool)$slots['isSubscribed'];
        }

        if (function_exists('app')) {
            try {
                $subRepo = app(\App\Domain\Repositories\SubscriptionRepositoryInterface::class);
                if ($subRepo !== null) {
                    return $subRepo->findOneBy(['user_id' => $currentUserId, 'thread_id' => $threadId]) !== null;
                }
            } catch (\Throwable) {
                return false;
            }
        }

        return false;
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
