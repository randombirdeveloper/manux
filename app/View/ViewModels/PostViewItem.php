<?php

declare(strict_types=1);

namespace App\View\ViewModels;

final class PostViewItem
{
    public function __construct(
        public readonly int $id,
        public readonly int $threadId,
        public readonly int $userId,
        public readonly string $authorName,
        public readonly string $authorAvatar,
        public readonly string $roleName,
        public readonly string $customTitle,
        public readonly int $authorPostsCount,
        public readonly string $authorJoined,
        public readonly int $authorReputation,
        public readonly bool $isOnline,
        public readonly string $createdAt,
        public readonly bool $isSolution,
        public readonly string $content,
        public readonly string $signature,
        public readonly array $authorStats = []
    ) {
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'id' => $this->id,
            'thread_id' => $this->threadId,
            'user_id' => $this->userId,
            'author_name', 'username' => $this->authorName,
            'author_avatar', 'avatar' => $this->authorAvatar,
            'role_name', 'role' => $this->roleName,
            'custom_title' => $this->customTitle,
            'author_posts_count', 'post_count' => $this->authorPostsCount,
            'author_joined' => $this->authorJoined,
            'author_reputation', 'reputation' => $this->authorReputation,
            'is_online' => $this->isOnline,
            'created_at' => $this->createdAt,
            'is_solution' => $this->isSolution,
            'content' => $this->content,
            'signature' => $this->signature,
            'author_stats', 'authorStats' => $this->authorStats,
            default => null,
        };
    }

    public function __isset(string $name): bool
    {
        return $this->__get($name) !== null;
    }
}
