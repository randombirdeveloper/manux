<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Services\TextPresenter;

class ThreadCardRenderer
{
    public function renderCard(mixed $thread): string
    {
        $threadTitle = TextPresenter::normalizeTitle(localized_value((string)($thread->title ?? '')));
        $views = (int)($thread->views ?? 0);
        $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
        $createdAt = TextPresenter::safeText(substr((string)($thread->created_at ?? ''), 0, 10));
        $rawAuthorName = !empty($thread->author_name)
            ? (string)$thread->author_name
            : (!empty($thread->username) ? (string)$thread->username : (string)__('threads.anonymous_author'));
        $authorName = TextPresenter::safeText($rawAuthorName);
        $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($thread->author_avatar ?? ($thread->avatar ?? '')));
        $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $prefixName = !empty($thread->prefix_name) ? TextPresenter::safeText((string)$thread->prefix_name) : null;
        $isPinned = !empty($thread->is_pinned);
        $isLocked = !empty($thread->is_locked);
        $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);

        $threadUrl = thread_url($thread);

        $authorId = (int)($thread->user_id ?? 0);
        $authorProfileUrl = $authorId > 0 && function_exists('route')
            ? route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId])
            : '';
        $authorAvatarInner = $authorAvatar !== ''
            ? "<span class='avatar-fallback avatar-fallback--md hidden' data-avatar-fallback aria-hidden='true'>{$initials}</span><img src='" . sanitize($authorAvatar) . "' alt='{$authorName}' class='thread-card__avatar user-avatar-img avatar' data-media-type='avatar' data-avatar-img />"
            : "<span class='avatar-fallback avatar-fallback--md' data-avatar-fallback>{$initials}</span>";
        $avatarMarkup = "<div class='thread-card__avatar-col user-avatar-wrap'>" . (
            $authorProfileUrl !== ''
                ? "<a href='{$authorProfileUrl}' class='thread-card__avatar-link' title='{$authorName}'>{$authorAvatarInner}</a>"
                : $authorAvatarInner
        ) . "</div>";

        $pinnedBadge = $isPinned ? "<span class='badge badge--primary text-[10px]'><i class='fa-solid fa-thumbtack mr-1'></i>" . sanitize((string)__('messages.pinned')) . "</span>" : "";
        $solvedBadge = $isSolved ? "<span class='badge badge--success text-[10px]'><i class='fa-solid fa-check mr-1'></i>" . sanitize((string)__('threads.solution_badge')) . "</span>" : "";
        $lockedBadge = $isLocked ? "<span class='badge badge--warning text-[10px]'><i class='fa-solid fa-lock mr-1'></i>" . sanitize((string)__('theme.thread.locked')) . "</span>" : "";
        $prefixBadge = $prefixName !== null ? "<span class='badge badge--outline text-[10px]'>{$prefixName}</span>" : "";
        $adultBadge = !empty($thread->is_adult) ? "<span class='badge badge--danger text-[10px] font-bold text-rose-500 bg-rose-500/10 border border-rose-500/20'>+18</span>" : "";

        return "<div class='thread-card " . ($isPinned ? 'thread-card--pinned' : '') . "'>
            <div class='thread-card__body'>
                {$avatarMarkup}
                <div class='thread-card__content'>
                    <div class='thread-card__header'>
                        {$pinnedBadge}
                        {$prefixBadge}
                        {$adultBadge}
                        <h3 class='thread-card__title'>
                            <a href='{$threadUrl}'>{$threadTitle}</a>
                        </h3>
                        {$solvedBadge}
                        {$lockedBadge}
                    </div>
                    <div class='thread-card__meta'>
                        " . ($authorProfileUrl !== '' ? "<a href='{$authorProfileUrl}' class='thread-card__author'>{$authorName}</a>" : "<span>{$authorName}</span>") . "
                        <span>&bull;</span>
                        <span>{$createdAt}</span>
                    </div>
                </div>
            </div>
            <div class='thread-card__stats'>
                <div class='thread-card__replies'>
                    <span class='thread-card__replies-count'>{$replyCount}</span> " . sanitize((string)__('messages.replies')) . "
                </div>
                <span class='thread-card__views-badge'>
                    <i class='fa-solid fa-eye text-primary'></i>
                    <span>{$views}</span>
                </span>
            </div>
        </div>";
    }
}
