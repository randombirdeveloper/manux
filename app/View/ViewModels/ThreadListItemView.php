<?php

declare(strict_types=1);

namespace App\View\ViewModels;

final class ThreadListItemView
{
    public readonly string $title;
    public readonly ?string $categoryName;

    public function __construct(
        public readonly int $id,
        string $title,
        public readonly string $slug,
        public readonly int $categoryId,
        public readonly int $userId,
        public readonly string $authorName,
        public readonly string $authorAvatar,
        public readonly int $replyCount,
        public readonly int $views,
        public readonly ?int $prefixId,
        public readonly ?string $prefixName,
        public readonly ?string $prefixBg,
        public readonly ?string $prefixColor,
        public readonly bool $isPinned,
        public readonly bool $isLocked,
        public readonly bool $isSolved,
        public readonly string $createdAt,
        public readonly string $updatedAt,
        public readonly string $lastPostAuthor,
        public readonly int $lastPostAuthorId = 0,
        ?string $categoryName = null,
        public readonly ?string $categorySlug = null,
        public readonly bool $isAdult = false,
        public readonly bool $isUnread = false,
        public readonly ?int $lastPostId = null,
        public readonly string $content = ''
    ) {
        $this->title = localized_value($title);
        $this->categoryName = $categoryName !== null ? localized_value($categoryName) : null;
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'id' => $this->id,
            'title' => localized_value($this->title),
            'content' => localized_value($this->content),
            'slug' => $this->slug,
            'category_id' => $this->categoryId,
            'user_id' => $this->userId,
            'author_name' => $this->authorName,
            'author_avatar' => $this->authorAvatar,
            'username' => $this->authorName,
            'avatar' => $this->authorAvatar,
            'reply_count', 'posts_count' => $this->replyCount,
            'views' => $this->views,
            'prefix_id' => $this->prefixId,
            'prefix_name' => $this->prefixName,
            'prefix_bg' => $this->prefixBg,
            'prefix_color' => $this->prefixColor,
            'is_pinned' => $this->isPinned,
            'is_locked' => $this->isLocked,
            'is_solved', 'has_solution' => $this->isSolved,
            'is_adult' => $this->isAdult,
            'is_unread' => $this->isUnread,
            'last_post_id' => $this->lastPostId,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'last_post_author' => $this->lastPostAuthor,
            'last_post_author_id' => $this->lastPostAuthorId,
            'author_profile_url', 'authorProfileUrl' => $this->userId > 0 && function_exists('route') ? route('user.profile', ['username' => $this->authorName !== '' ? $this->authorName : 'user', 'id' => $this->userId]) : '',
            'last_author_profile_url', 'lastAuthorProfileUrl' => $this->lastPostAuthorId > 0 && function_exists('route') ? route('user.profile', ['username' => $this->lastPostAuthor !== '' ? $this->lastPostAuthor : 'user', 'id' => $this->lastPostAuthorId]) : '',
            'initials' => mb_strtoupper(mb_substr($this->authorName !== '' ? $this->authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8'),
            'thread_url', 'threadUrl' => function_exists('thread_url') ? thread_url($this) : '',
            'category_name' => $this->categoryName !== null ? localized_value($this->categoryName) : null,
            'category_slug' => $this->categorySlug,
            default => null,
        };
    }

    public function __isset(string $name): bool
    {
        return $this->__get($name) !== null;
    }
}
