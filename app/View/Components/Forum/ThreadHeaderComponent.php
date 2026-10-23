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
        $tTitle = localized_value(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? ''));

        $anonFallback = (string)__('threads.anonymous_author');
        $authorName = is_object($thread)
            ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback))
            : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback));

        $authorId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $rawAvatar = (string)(is_object($thread)
            ? ($thread->author_avatar ?? ($thread->avatar ?? ''))
            : ($thread['author_avatar'] ?? ($thread['avatar'] ?? '')));
        $avatarUrl = $rawAvatar !== '' ? UploadPathConfig::getAvatarUrl($rawAvatar) : '';

        $authorUrl = ($authorId > 0 && function_exists('route'))
            ? route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId])
            : '#';

        $roleName = is_object($thread)
            ? (string)($thread->role_name ?? '')
            : (string)($thread['role_name'] ?? '');

        $membersFallback = (string)__('components.navbar.members');
        $showRole = $roleName !== '' && $roleName !== $membersFallback;

        $createdAtRaw = (string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
        $createdAt = $this->formatDisplayDate($createdAtRaw);
        $views = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
        $replies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        $isPinned = !empty(is_object($thread) ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $isSolved = !empty(is_object($thread) ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false)) || !empty($slots['solutionPost']);

        $category = $slots['category'] ?? null;
        $categoryName = '';
        $categoryUrl = '#';
        $categoryColor = 'var(--color-primary)';
        if ($category !== null) {
            $catId = (int)(is_object($category) ? ($category->id ?? 0) : ($category['id'] ?? 0));
            $catSlug = trim((string)(is_object($category) ? ($category->slug ?? '') : ($category['slug'] ?? '')));
            $rawCategoryName = is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? '');
            $categoryName = localized_value($rawCategoryName);
            $categoryColor = is_object($category) ? (string)($category->color ?? 'var(--color-primary)') : (string)($category['color'] ?? 'var(--color-primary)');
            if ($catId > 0 && function_exists('route')) {
                $categoryUrl = route('categories.show', ['slug' => $catSlug !== '' ? $catSlug : (string)$catId, 'id' => (string)$catId]);
            }
        }

        $replyAvail = $slots['replyAvailability'] ?? [];
        $canReply = !empty($replyAvail['can_reply']) || (empty($replyAvail) && !$isLocked && (current_user_id() ?? 0) > 0);
        $isGuest = !empty($replyAvail['is_guest']) || ((current_user_id() ?? 0) <= 0);
        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));
        $loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));

        $currentUserId = (current_user_id() ?? 0);
        $isSubscribed = $this->resolveSubscribed($slots, $currentUserId, $tId);

        $toolbarHtml = $this->toolbarRenderer->renderToolbar(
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

        return $this->renderView('theme.default.block.forum.thread_header', [
            'thread_title' => $tTitle,
            'category_name' => $categoryName,
            'category_url' => $categoryUrl,
            'category_color' => $categoryColor,
            'show_badges' => !empty($p['show_badges']),
            'is_pinned' => $isPinned,
            'is_locked' => $isLocked,
            'is_solved' => $isSolved,
            'pinned_text' => (string)__('messages.pinned'),
            'locked_text' => (string)__('theme.thread.locked'),
            'solved_text' => (string)__('threads.solution_badge'),
            'author_id' => $authorId,
            'author_url' => $authorUrl,
            'author_name' => $authorName,
            'author_avatar_html' => $this->renderAuthorAvatar($authorName, $avatarUrl, $authorId),
            'show_role' => $showRole,
            'role_name' => $roleName,
            'created_at_raw' => $createdAtRaw,
            'created_at' => $createdAt,
            'replies' => $replies,
            'replies_label' => (string)__('messages.replies'),
            'views' => $views,
            'views_label' => (string)__('messages.views'),
            'toolbar_html' => $toolbarHtml,
        ]);
    }

    private function renderAuthorAvatar(string $authorName, string $avatarUrl, int $authorId): string
    {
        if (function_exists('render_partial')) {
            return render_partial('avatar', [
                'username' => $authorName,
                'avatarUrl' => $avatarUrl,
                'userId' => $authorId,
                'size' => 28,
                'loading' => 'eager',
                'class' => 'thread-header-author-avatar-wrap',
            ]);
        }

        $initials = AvatarIdentityResolver::resolveInitials($authorName);
        $paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($authorName, $authorId);
        return "<div class='user-avatar-wrap thread-header-author-avatar-wrap' data-avatar-size='28' data-user-avatar><div class='user-avatar-fallback avatar-fallback avatar-fallback--palette-{$paletteIndex}' data-avatar-fallback aria-hidden='true'>{$initials}</div></div>";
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
