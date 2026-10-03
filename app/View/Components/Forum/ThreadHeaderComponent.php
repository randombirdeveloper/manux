<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\UploadPathConfig;
use App\View\AvatarIdentityResolver;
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
            $categoryName = $this->sanitize(is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? ''));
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
        
        $authorAvatarHtml = '';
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
            $authorAvatarHtml = (string)ob_get_clean();
        } else {
            $initials = AvatarIdentityResolver::resolveInitials($authorName);
            $paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($authorName, $authorId);
            $authorAvatarHtml = "<div class='user-avatar-wrap thread-header-author-avatar-wrap' style='--avatar-size: 28px;' data-user-avatar><div class='user-avatar-fallback avatar-fallback avatar-fallback--palette-{$paletteIndex}' data-avatar-fallback aria-hidden='true'>{$initials}</div></div>";
        }

        $html .= "</div>
            </div>
            <h1 class='thread-header-title'>{$tTitle}</h1>
            <div class='thread-header-meta'>
                <a href='{$authorUrl}' class='thread-header-meta__item thread-header-meta__author' data-user-card-hover data-user-id='{$authorId}'>
                    {$authorAvatarHtml}
                    <span class='font-semibold'>{$authorName}</span>
                    {$roleHtml}
                </a>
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

        $hasSearch = !empty($p['show_search']);
        $hasActions = !empty($p['show_actions']);
        $currentUserId = (current_user_id() ?? 0);
        $isSubscribed = false;
        if ($currentUserId > 0 && $tId > 0) {
            if (isset($slots['isSubscribed'])) {
                $isSubscribed = (bool)$slots['isSubscribed'];
            } elseif (function_exists('app')) {
                try {
                    $subRepo = app(\App\Domain\Repositories\SubscriptionRepositoryInterface::class);
                    if ($subRepo !== null) {
                        $isSubscribed = $subRepo->findOneBy(['user_id' => $currentUserId, 'thread_id' => $tId]) !== null;
                    }
                } catch (\Throwable) {
                    $isSubscribed = false;
                }
            }
        }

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

            $orientation = (string)($slots['postbitOrientation'] ?? 'vertical');
            $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
            $config = (array)($slots['postbitConfig'] ?? []);
            $allowOverride = !isset($config['user_override_allowed']) || in_array($config['user_override_allowed'], [true, 1, '1'], true);

            if ($allowOverride && !empty($slots['isThreadDetail'])) {
                $layoutLabel = sanitize((string)__('theme.postbit_layout_label'));
                $html .= "<div class='postbit-layout-switch thread-toolbar__layout-switch' role='group' aria-label='{$layoutLabel}'>";
                foreach (['horizontal' => 'bars', 'vertical' => 'table-columns'] as $mode => $icon) {
                    $name = sanitize((string)($mode === 'horizontal' ? __('theme.orientation_horizontal') : __('theme.orientation_vertical')));
                    $description = sanitize((string)($mode === 'horizontal' ? __('theme.postbit_side_by_side') : __('theme.postbit_stacked')));
                    $pressed = $orientation === $mode ? 'true' : 'false';
                    $html .= "<button type='button' class='postbit-layout-switch__button thread-toolbar__layout-btn' data-postbit-mode='{$mode}' aria-controls='thread-posts-flow' aria-pressed='{$pressed}' title='{$description}'>
                        <i class='fa-solid fa-{$icon}' aria-hidden='true'></i>
                        <span>{$name}</span>
                    </button>";
                }
                $html .= "</div>";
            }

            if ($hasActions) {
                $shareText = sanitize((string)__('theme.thread.share'));
                $replyText = sanitize((string)__('messages.leave_reply'));
                $followText = sanitize((string)__('theme.thread_view.follow'));
                $unfollowText = sanitize((string)__('theme.thread_view.unfollow'));
                $followLabel = $isSubscribed ? $unfollowText : $followText;
                $followIcon = $isSubscribed ? 'fa-solid fa-bookmark text-primary' : 'fa-regular fa-bookmark';
                $subscribedAttr = $isSubscribed ? 'true' : 'false';
                $activeClass = $isSubscribed ? ' is-active' : '';

                $html .= "<div class='thread-header-actions'>";

                if ($currentUserId > 0) {
                    $html .= "<button type='button' class='btn btn--outline thread-toolbar__action{$activeClass}' data-action='follow-thread' data-thread-id='{$tId}' data-subscribed='{$subscribedAttr}' data-follow-label='{$followText}' data-unfollow-label='{$unfollowText}' title='{$followLabel}' aria-label='{$followLabel}' aria-pressed='{$subscribedAttr}'>
                        <i class='{$followIcon} text-xs' aria-hidden='true'></i><span>{$followLabel}</span>
                    </button>";
                }

                $sharePluginHtml = class_exists(\App\Plugins\SocialSharePlugin\SocialSharePlugin::class)
                    ? \App\Plugins\SocialSharePlugin\SocialSharePlugin::render($threadUrl, $tTitle)
                    : '';

                if ($sharePluginHtml !== '') {
                    $html .= "<div class='thread-share-wrap' style='position: relative; display: inline-block;'>
                        <button type='button' class='btn btn--outline thread-toolbar__action' data-action='toggle-share-menu' data-url='{$this->sanitize($threadUrl)}' title='{$shareText}' aria-label='{$shareText}' aria-expanded='false' aria-haspopup='true'>
                            <i class='fa-solid fa-share-nodes text-xs' aria-hidden='true'></i><span>{$shareText}</span>
                        </button>
                        {$sharePluginHtml}
                    </div>";
                } else {
                    $html .= "<button type='button' class='btn btn--outline thread-toolbar__action' data-action='share' data-url='{$this->sanitize($threadUrl)}' title='{$shareText}' aria-label='{$shareText}'>
                        <i class='fa-solid fa-share-nodes text-xs' aria-hidden='true'></i><span>{$shareText}</span>
                    </button>";
                }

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
                $html .= render_slot('thread.detail.header_actions', ['thread' => $thread, 'thread_id' => $tId, 'current_user_id' => $currentUserId]);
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
