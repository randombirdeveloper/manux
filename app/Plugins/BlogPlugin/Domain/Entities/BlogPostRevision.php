<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

use App\Domain\TranslatableTrait;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;

class BlogPostRevision
{
    use TranslatableTrait;

    private array $categories = [];
    private array $tags = [];
    private array $media = [];

    public function __construct(
        private ?int $id,
        private int $postId,
        private int $revisionNumber,
        private int $authorId,
        private ?int $reviewerId,
        private string $title,
        private ?string $excerpt,
        private string $content,
        private ?string $coverImagePath,
        private BlogReviewStatus $status,
        private int $version,
        private ?string $feedbackNote,
        private string $createdAt,
        private string $updatedAt,
        private ?string $reviewedAt = null,
        private bool $isAiGenerated = false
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

    public function getPostId(): int
    {
        return $this->postId;
    }

    public function setPostId(int $postId): void
    {
        $this->postId = $postId;
    }

    public function getRevisionNumber(): int
    {
        return $this->revisionNumber;
    }

    public function setRevisionNumber(int $revisionNumber): void
    {
        $this->revisionNumber = $revisionNumber;
    }

    public function getAuthorId(): int
    {
        return $this->authorId;
    }

    public function getReviewerId(): ?int
    {
        return $this->reviewerId;
    }

    public function setReviewerId(?int $reviewerId): void
    {
        $this->reviewerId = $reviewerId;
    }

    public function getTitle(?string $locale = null): string
    {
        return $this->getTranslation('title', $locale);
    }

    public function getRawTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getExcerpt(?string $locale = null): ?string
    {
        if ($this->excerpt === null) {
            return null;
        }
        $trans = $this->getTranslation('excerpt', $locale);
        return $trans !== '' ? $trans : $this->excerpt;
    }

    public function getRawExcerpt(): ?string
    {
        return $this->excerpt;
    }

    public function setExcerpt(?string $excerpt): void
    {
        $this->excerpt = $excerpt;
    }

    public function getContent(?string $locale = null): string
    {
        return $this->getTranslation('content', $locale);
    }

    public function getRawContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): void
    {
        $this->content = $content;
    }

    public function getCoverImagePath(): ?string
    {
        return $this->coverImagePath;
    }

    public function setCoverImagePath(?string $coverImagePath): void
    {
        $this->coverImagePath = $coverImagePath;
    }

    public function getStatus(): BlogReviewStatus
    {
        return $this->status;
    }

    public function setStatus(BlogReviewStatus $status): void
    {
        $this->status = $status;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function setVersion(int $version): void
    {
        $this->version = $version;
    }

    public function getFeedbackNote(): ?string
    {
        return $this->feedbackNote;
    }

    public function setFeedbackNote(?string $feedbackNote): void
    {
        $this->feedbackNote = $feedbackNote;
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

    public function getReviewedAt(): ?string
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(?string $reviewedAt): void
    {
        $this->reviewedAt = $reviewedAt;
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

    public function getMedia(): array
    {
        return $this->media;
    }

    public function isAiGenerated(): bool
    {
        return $this->isAiGenerated;
    }

    public function setIsAiGenerated(bool $isAiGenerated): void
    {
        $this->isAiGenerated = $isAiGenerated;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'post_id' => $this->postId,
            'revision_number' => $this->revisionNumber,
            'author_id' => $this->authorId,
            'reviewer_id' => $this->reviewerId,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'cover_image_path' => $this->coverImagePath,
            'status' => $this->status->value,
            'version' => $this->version,
            'feedback_note' => $this->feedbackNote,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'reviewed_at' => $this->reviewedAt,
            'is_ai_generated' => $this->isAiGenerated,
        ];
    }
}
