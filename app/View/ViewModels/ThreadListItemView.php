<?php

declare(strict_types=1);

namespace App\View\ViewModels;

final class ThreadListItemView
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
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
        public readonly ?string $categoryName = null,
        public readonly ?string $categorySlug = null,
        public readonly bool $isAdult = false
    ) {
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'id' => $this->id,
            'title' => $this->title,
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
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'last_post_author' => $this->lastPostAuthor,
            'category_name' => $this->categoryName,
            'category_slug' => $this->categorySlug,
            default => null,
        };
    }

    public function __isset(string $name): bool
    {
        return $this->__get($name) !== null;
    }
}
