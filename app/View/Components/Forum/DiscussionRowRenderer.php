<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Services\TextPresenter;

class DiscussionRowRenderer
{
    public function renderRow(mixed $thread): string
    {
        $tId = (int)($thread->id ?? 0);
        $tTitle = localized_value((string)($thread->title ?? ''));
        $tTitleSanitized = TextPresenter::normalizeTitle($tTitle);
        $tUrl = thread_url($thread);
        $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
        $views = (int)($thread->views ?? 0);
        $rawAuthorName = !empty($thread->author_name)
            ? (string)$thread->author_name
            : (!empty($thread->username) ? (string)$thread->username : (string)__('threads.anonymous_author'));
        $authorName = TextPresenter::safeText($rawAuthorName);
        $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($thread->author_avatar ?? ($thread->avatar ?? '')));
        $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $paletteIndex = (abs(crc32((string)$tId . $initials)) % 6) + 1;
        $authorId = (int)($thread->user_id ?? 0);
        $authorProfileUrl = $authorId > 0 && function_exists('route')
            ? route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId])
            : '';
        $avatarInner = $authorAvatar !== ''
            ? "<img src='" . sanitize($authorAvatar) . "' alt='{$authorName}' class='discussion-row__avatar avatar' data-media-type='avatar' />"
            : "<span class='avatar-fallback avatar-fallback--md overview-avatar--palette-{$paletteIndex}'>{$initials}</span>";
        $avatarMarkup = $authorProfileUrl !== ''
            ? "<a href='{$authorProfileUrl}' class='discussion-row__avatar-link' title='{$authorName}'>{$avatarInner}</a>"
            : $avatarInner;

        $isPinned = !empty($thread->is_pinned);
        $prefixName = !empty($thread->prefix_name) ? TextPresenter::safeText((string)$thread->prefix_name) : null;

        $catName = !empty($thread->category_name) ? TextPresenter::safeText(localized_value((string)$thread->category_name)) : null;
        $catSlug = !empty($thread->category_slug) ? (string)$thread->category_slug : (string)($thread->category_id ?? '');
        $categoryMarkup = '';
        if ($catName !== null && $catName !== '') {
            $catLinkUrl = $catSlug !== ''
                ? route('categories.show', ['slug' => $catSlug, 'id' => (string)($thread->category_id ?? $catSlug)])
                : '';
            $categoryMarkup = $catLinkUrl !== ''
                ? "<a href='{$catLinkUrl}' class='discussion-row__category'>{$catName}</a>"
                : "<span class='discussion-row__category'>{$catName}</span>";
        }

        $createdAt = (string)($thread->created_at ?? '');
        $createdAtFormatted = function_exists('format_localized_date') ? format_localized_date($createdAt) : substr($createdAt, 0, 10);
        $lastAuthor = TextPresenter::safeText((string)($thread->last_post_author ?? $authorName));
        $lastPostAuthorId = (int)($thread->last_post_author_id ?? ($thread->user_id ?? 0));
        $lastAuthorProfileUrl = $lastPostAuthorId > 0 && function_exists('route')
            ? route('user.profile', ['username' => $lastAuthor !== '' ? $lastAuthor : 'user', 'id' => (string)$lastPostAuthorId])
            : '';
        $lastAuthorMarkup = $lastAuthorProfileUrl !== ''
            ? "<a href='{$lastAuthorProfileUrl}' class='discussion-row__last-author' title='{$lastAuthor}'>{$lastAuthor}</a>"
            : "<span class='discussion-row__last-author' title='{$lastAuthor}'>{$lastAuthor}</span>";
        $lastAuthorCompact = $lastAuthorProfileUrl !== ''
            ? "<a href='{$lastAuthorProfileUrl}' class='discussion-row__last-compact-author' title='{$lastAuthor}'>{$lastAuthor}</a>"
            : $lastAuthor;
        $lastAt = (string)($thread->updated_at ?? $createdAt);
        $lastAtFormatted = function_exists('format_localized_date') ? format_localized_date($lastAt) : substr($lastAt, 0, 10);

        $badges = $this->renderBadges($thread, $prefixName, $isPinned);

        $authorMarkup = $authorProfileUrl !== ''
            ? "<a href='{$authorProfileUrl}' class='discussion-row__author'>{$authorName}</a>"
            : "<span class='discussion-row__author'>{$authorName}</span>";
        $metaItems = [$authorMarkup];
        if ($categoryMarkup !== '') {
            $metaItems[] = $categoryMarkup;
        }
        $metaItems[] = "<time class='discussion-row__date'>{$createdAtFormatted}</time>";
        $metaHtml = implode("<span class='discussion-row__meta-dot'>·</span>", $metaItems);

        $repliesLabel = sanitize((string)__('messages.replies'));
        $viewsLabel = sanitize((string)__('messages.views'));

        $replyCountFormatted = number_format($replyCount);
        $viewsFormatted = number_format($views);

        return "<article class='discussion-row" . ($isPinned ? " discussion-row--pinned" : "") . "' data-thread-id='{$tId}'>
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
                    <span class='discussion-row__stat discussion-row__stat--replies' title='{$repliesLabel}'>
                        <i class='fa-regular fa-comment-dots discussion-row__stat-icon' aria-hidden='true'></i>
                        <strong class='discussion-row__stat-val'>{$replyCountFormatted}</strong>
                        <span class='discussion-row__stat-lbl'>{$repliesLabel}</span>
                    </span>
                    <span class='discussion-row__stat-dot'>·</span>
                    <span class='discussion-row__stat discussion-row__stat--views' title='{$viewsLabel}'>
                        <i class='fa-regular fa-eye discussion-row__stat-icon' aria-hidden='true'></i>
                        <span class='discussion-row__stat-val'>{$viewsFormatted}</span>
                        <span class='discussion-row__stat-lbl'>{$viewsLabel}</span>
                    </span>
                    <span class='discussion-row__stat-dot'>·</span>
                    <span class='discussion-row__last-compact'>
                        <i class='fa-regular fa-clock discussion-row__stat-icon' aria-hidden='true'></i>
                        <span>{$lastAuthorCompact}, {$lastAtFormatted}</span>
                    </span>
                </div>
            </div>
            <div class='discussion-row__stats'>
                <div class='discussion-row__metric discussion-row__metric--replies' title='{$repliesLabel}: {$replyCountFormatted}'>
                    <div class='discussion-row__metric-pill'>
                        <span class='discussion-row__metric-icon'><i class='fa-regular fa-comment-dots' aria-hidden='true'></i></span>
                        <span class='discussion-row__metric-val'>{$replyCountFormatted}</span>
                    </div>
                    <span class='discussion-row__metric-lbl'>{$repliesLabel}</span>
                </div>
                <div class='discussion-row__metric discussion-row__metric--views' title='{$viewsLabel}: {$viewsFormatted}'>
                    <div class='discussion-row__metric-pill'>
                        <span class='discussion-row__metric-icon'><i class='fa-regular fa-eye' aria-hidden='true'></i></span>
                        <span class='discussion-row__metric-val'>{$viewsFormatted}</span>
                    </div>
                    <span class='discussion-row__metric-lbl'>{$viewsLabel}</span>
                </div>
            </div>
            <div class='discussion-row__last-post'>
                {$lastAuthorMarkup}
                <span class='discussion-row__last-date'>{$lastAtFormatted}</span>
            </div>
        </article>";
    }

    private function renderBadges(mixed $thread, ?string $prefixName, bool $isPinned): string
    {
        $badges = '';
        if ($isPinned) {
            $badges .= "<span class='badge badge--primary text-[10px]'><i class='fa-solid fa-thumbtack mr-1'></i>" . sanitize((string)__('messages.pinned')) . "</span>";
        }
        if ($prefixName !== null) {
            $badges .= "<span class='badge badge--outline text-[10px]'>{$prefixName}</span>";
        }
        if (!empty($thread->is_adult)) {
            $badges .= "<span class='badge badge--danger text-[10px] font-bold text-rose-500 bg-rose-500/10 border border-rose-500/20'>+18</span>";
        }
        if (!empty($thread->is_solved) || !empty($thread->has_solution)) {
            $badges .= "<span class='badge badge--success text-[10px]'><i class='fa-solid fa-check mr-1'></i>" . sanitize((string)__('threads.solution_badge')) . "</span>";
        }
        if (!empty($thread->is_locked)) {
            $badges .= "<span class='badge badge--warning text-[10px]'><i class='fa-solid fa-lock mr-1'></i>" . sanitize((string)__('theme.thread.locked')) . "</span>";
        }
        return $badges;
    }
}
