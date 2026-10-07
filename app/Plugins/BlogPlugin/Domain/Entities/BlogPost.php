<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;

class BlogPost
{
    private ?BlogPostRevision $currentRevision = null;
    private ?BlogPostRevision $liveRevision = null;
    private array $categories = [];
    private array $tags = [];
    private ?array $authorData = null;
    private ?int $periodViews = null;

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $authorId,
        private ?int $currentRevisionId,
        private ?int $publishedRevisionId,
        private ?int $liveRevisionId,
        private string $slug,
        private BlogPostStatus $status,
        private int $readingTime,
        private string $commentStatus,
        private int $viewCount,
        private string $createdAt,
        private string $updatedAt,
        private ?string $publishedAt = null,
        private ?string $deletedAt = null
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getAuthorId(): int
    {
        return $this->authorId;
    }

    public function getCurrentRevisionId(): ?int
    {
        return $this->currentRevisionId;
    }

    public function setCurrentRevisionId(?int $id): void
    {
        $this->currentRevisionId = $id;
    }

    public function getPublishedRevisionId(): ?int
    {
        return $this->publishedRevisionId;
    }

    public function setPublishedRevisionId(?int $id): void
    {
        $this->publishedRevisionId = $id;
    }

    public function getLiveRevisionId(): ?int
    {
        return $this->liveRevisionId;
    }

    public function setLiveRevisionId(?int $id): void
    {
        $this->liveRevisionId = $id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getStatus(): BlogPostStatus
    {
        return $this->status;
    }

    public function setStatus(BlogPostStatus $status): void
    {
        $this->status = $status;
    }

    public function getReadingTime(): int
    {
        return $this->readingTime;
    }

    public function setReadingTime(int $readingTime): void
    {
        $this->readingTime = $readingTime;
    }

    public function getCommentStatus(): string
    {
        return $this->commentStatus;
    }

    public function setCommentStatus(string $commentStatus): void
    {
        $this->commentStatus = $commentStatus;
    }

    public function getViewCount(): int
    {
        return $this->viewCount;
    }

    public function setViewCount(int $viewCount): void
    {
        $this->viewCount = $viewCount;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    public function getPublishedAt(): ?string
    {
        return $this->publishedAt;
    }

    public function setPublishedAt(?string $publishedAt): void
    {
        $this->publishedAt = $publishedAt;
    }

    public function getDeletedAt(): ?string
    {
        return $this->deletedAt;
    }

    public function setDeletedAt(?string $deletedAt): void
    {
        $this->deletedAt = $deletedAt;
    }

    public function getCurrentRevision(): ?BlogPostRevision
    {
        return $this->currentRevision;
    }

    public function setCurrentRevision(?BlogPostRevision $revision): void
    {
        $this->currentRevision = $revision;
    }

    public function getLiveRevision(): ?BlogPostRevision
    {
        return $this->liveRevision;
    }

    public function setLiveRevision(?BlogPostRevision $revision): void
    {
        $this->liveRevision = $revision;
    }

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function setCategories(array $categories): void
    {
        $this->categories = $categories;
    }

    public function getTags(): array
    {
        return $this->tags;
    }

    public function setTags(array $tags): void
    {
        $this->tags = $tags;
    }

    public function getAuthorData(): ?array
    {
        return $this->authorData;
    }

    public function setAuthorData(?array $authorData): void
    {
        $this->authorData = $authorData;
    }

    public function getTitle(): string
    {
        return ($this->liveRevision ?? $this->currentRevision)?->getTitle() ?? '';
    }

    public function getContent(): string
    {
        return ($this->liveRevision ?? $this->currentRevision)?->getContent() ?? '';
    }

    public function getExcerpt(): ?string
    {
        return ($this->liveRevision ?? $this->currentRevision)?->getExcerpt();
    }

    public function getCoverImagePath(): ?string
    {
        return ($this->liveRevision ?? $this->currentRevision)?->getCoverImagePath();
    }

    public function isAiGenerated(): bool
    {
        return ($this->liveRevision ?? $this->currentRevision)?->isAiGenerated() ?? false;
    }

    public function getPeriodViews(): ?int
    {
        return $this->periodViews;
    }

    public function setPeriodViews(?int $periodViews): void
    {
        $this->periodViews = $periodViews;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'author_id' => $this->authorId,
            'current_revision_id' => $this->currentRevisionId,
            'published_revision_id' => $this->publishedRevisionId,
            'live_revision_id' => $this->liveRevisionId,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'reading_time' => $this->readingTime,
            'comment_status' => $this->commentStatus,
            'view_count' => $this->viewCount,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'published_at' => $this->publishedAt,
            'deleted_at' => $this->deletedAt,
            'is_ai_generated' => $this->isAiGenerated(),
            'period_views' => $this->periodViews,
        ];
    }
}
