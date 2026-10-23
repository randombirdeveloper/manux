<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\FileLoader;
use App\Services\TextPresenter;

class ThreadCardRenderer
{
    public function renderCard(mixed $thread): string
    {
        $threadTitle = html_entity_decode(
            TextPresenter::normalizeTitle(localized_value((string)($thread->title ?? ''))),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
        $views = (int)($thread->views ?? 0);
        $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
        $rawCreatedAt = (string)($thread->created_at ?? '');
        $createdAt = ($rawCreatedAt !== '' && function_exists('format_localized_date'))
            ? format_localized_date($rawCreatedAt)
            : substr($rawCreatedAt, 0, 10);
        $rawAuthorName = !empty($thread->author_name)
            ? (string)$thread->author_name
            : (!empty($thread->username) ? (string)$thread->username : (string)__('threads.anonymous_author'));
        $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($thread->author_avatar ?? ($thread->avatar ?? '')));
        $initials = mb_strtoupper(mb_substr($rawAuthorName !== '' ? $rawAuthorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $prefixName = !empty($thread->prefix_name) ? (string)$thread->prefix_name : null;
        $isPinned = !empty($thread->is_pinned);
        $isLocked = !empty($thread->is_locked);
        $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);

        $threadUrl = thread_url($thread);

        $authorId = (int)($thread->user_id ?? 0);
        $authorProfileUrl = $authorId > 0 && function_exists('route')
            ? route('user.profile', ['username' => $rawAuthorName !== '' ? $rawAuthorName : 'user', 'id' => (string)$authorId])
            : '';

        return trim(FileLoader::capture('theme.default.block.forum.thread_card', [
            'thread_title' => $threadTitle,
            'thread_url' => $threadUrl,
            'views' => $views,
            'reply_count' => $replyCount,
            'created_at' => $createdAt,
            'author_name' => $rawAuthorName,
            'author_avatar' => $authorAvatar,
            'author_profile_url' => $authorProfileUrl,
            'initials' => $initials,
            'prefix_name' => $prefixName,
            'is_pinned' => $isPinned,
            'is_locked' => $isLocked,
            'is_solved' => $isSolved,
            'is_adult' => !empty($thread->is_adult),
            'adult_badge_text' => '+18',
            'pinned_label' => (string)__('messages.pinned'),
            'solved_label' => (string)__('threads.solution_badge'),
            'locked_label' => (string)__('theme.thread.locked'),
            'replies_label' => (string)__('messages.replies'),
        ]));
    }
}
