<?php

declare(strict_types=1);

namespace App\View\ViewModels;

use JsonSerializable;

final class TopicViewModel implements JsonSerializable
{
    public readonly string $title;
    public readonly string $categoryName;

    public function __construct(
        public readonly int $id,
        string $title,
        public readonly string $slug,
        public readonly string $contentHtml,
        public readonly string $authorName,
        public readonly string $authorAvatarUrl,
        public readonly string $createdAtHuman,
        public readonly int $viewsCount = 0,
        public readonly int $replyCount = 0,
        public readonly bool $isSolved = false,
        public readonly bool $isLocked = false,
        public readonly bool $isPinned = false,
        public readonly array $tags = [],
        string $categoryName = '',
        public readonly string $categoryUrl = '',
        public readonly string $tenantId = 'default'
    ) {
        $this->title = localized_value($title);
        $this->categoryName = localized_value($categoryName);
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (int)($data['id'] ?? 0),
            localized_value((string)($data['title'] ?? '')),
            (string)($data['slug'] ?? ''),
            (string)($data['content_html'] ?? ($data['content'] ?? '')),
            (string)($data['author_name'] ?? ($data['username'] ?? '')),
            (string)($data['author_avatar_url'] ?? ($data['avatar'] ?? '')),
            (string)($data['created_at_human'] ?? ($data['created_at'] ?? '')),
            (int)($data['views_count'] ?? ($data['views'] ?? 0)),
            (int)($data['reply_count'] ?? ($data['posts_count'] ?? 0)),
            (bool)($data['is_solved'] ?? false),
            (bool)($data['is_locked'] ?? false),
            (bool)($data['is_pinned'] ?? false),
            (array)($data['tags'] ?? []),
            localized_value((string)($data['category_name'] ?? '')),
            (string)($data['category_url'] ?? ''),
            (string)($data['tenant_id'] ?? 'default')
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'content_html' => $this->contentHtml,
            'author_name' => $this->authorName,
            'author_avatar_url' => $this->authorAvatarUrl,
            'created_at_human' => $this->createdAtHuman,
            'views_count' => $this->viewsCount,
            'reply_count' => $this->replyCount,
            'is_solved' => $this->isSolved,
            'is_locked' => $this->isLocked,
            'is_pinned' => $this->isPinned,
            'tags' => $this->tags,
            'category_name' => $this->categoryName,
            'category_url' => $this->categoryUrl,
            'tenant_id' => $this->tenantId,
        ];
    }
}
