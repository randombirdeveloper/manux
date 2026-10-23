<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;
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

        $isPinned = !empty($thread->is_pinned);
        $prefixName = !empty($thread->prefix_name) ? TextPresenter::safeText((string)$thread->prefix_name) : null;

        $catName = !empty($thread->category_name) ? TextPresenter::safeText(localized_value((string)$thread->category_name)) : '';
        $catSlug = !empty($thread->category_slug) ? (string)$thread->category_slug : (string)($thread->category_id ?? '');
        $catLinkUrl = ($catName !== '' && $catSlug !== '')
            ? route('categories.show', ['slug' => $catSlug, 'id' => (string)($thread->category_id ?? $catSlug)])
            : '';

        $createdAt = (string)($thread->created_at ?? '');
        $createdAtFormatted = function_exists('format_localized_date') ? format_localized_date($createdAt) : substr($createdAt, 0, 10);
        $lastAuthor = TextPresenter::safeText((string)($thread->last_post_author ?? $authorName));
        $lastPostAuthorId = (int)($thread->last_post_author_id ?? ($thread->user_id ?? 0));
        $lastAuthorProfileUrl = $lastPostAuthorId > 0 && function_exists('route')
            ? route('user.profile', ['username' => $lastAuthor !== '' ? $lastAuthor : 'user', 'id' => (string)$lastPostAuthorId])
            : '';
        $lastAt = (string)($thread->updated_at ?? $createdAt);
        $lastAtFormatted = function_exists('format_localized_date') ? format_localized_date($lastAt) : substr($lastAt, 0, 10);

        return FileLoader::capture('theme.default.block.forum.discussion_row', [
            'tId' => $tId,
            'isPinned' => $isPinned,
            'authorProfileUrl' => $authorProfileUrl,
            'authorName' => $authorName,
            'authorAvatar' => $authorAvatar !== '' ? sanitize($authorAvatar) : '',
            'paletteIndex' => $paletteIndex,
            'initials' => $initials,
            'pinnedLabel' => sanitize((string)__('messages.pinned')),
            'prefixName' => $prefixName,
            'isAdult' => !empty($thread->is_adult),
            'isSolved' => !empty($thread->is_solved) || !empty($thread->has_solution),
            'solvedLabel' => sanitize((string)__('threads.solution_badge')),
            'isLocked' => !empty($thread->is_locked),
            'lockedLabel' => sanitize((string)__('theme.thread.locked')),
            'tUrl' => $tUrl,
            'tTitleSanitized' => $tTitleSanitized,
            'catName' => $catName,
            'catLinkUrl' => $catLinkUrl,
            'createdAtFormatted' => $createdAtFormatted,
            'repliesLabel' => sanitize((string)__('messages.replies')),
            'viewsLabel' => sanitize((string)__('messages.views')),
            'replyCountFormatted' => number_format($replyCount),
            'viewsFormatted' => number_format($views),
            'lastAuthorProfileUrl' => $lastAuthorProfileUrl,
            'lastAuthor' => $lastAuthor,
            'lastAtFormatted' => $lastAtFormatted,
        ]);
    }
}
