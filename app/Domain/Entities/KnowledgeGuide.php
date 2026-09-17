<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\KnowledgeGuideStatus;

final class KnowledgeGuide
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $category_id = 0;
    public int $author_id = 0;
    public ?int $source_thread_id = null;
    public ?int $source_post_id = null;
    public string $content_locale = 'tr';
    public ?int $current_published_revision_id = null;
    public int $status = 0;
    public string $created_at = '';
    public string $updated_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
        $this->status = KnowledgeGuideStatus::DRAFT->value;
    }

    public function getStatus(): KnowledgeGuideStatus
    {
        return KnowledgeGuideStatus::fromValue($this->status);
    }

    public function setStatus(int|string|KnowledgeGuideStatus $status): void
    {
        $this->status = KnowledgeGuideStatus::fromValue($status)->value;
    }

    public function isPublished(): bool
    {
        return $this->getStatus() === KnowledgeGuideStatus::PUBLISHED;
    }

    public function isDraft(): bool
    {
        return $this->getStatus() === KnowledgeGuideStatus::DRAFT;
    }

    public function isReview(): bool
    {
        return $this->getStatus() === KnowledgeGuideStatus::REVIEW;
    }

    public function isRejected(): bool
    {
        return $this->getStatus() === KnowledgeGuideStatus::REJECTED;
    }

    public function isArchived(): bool
    {
        return $this->getStatus() === KnowledgeGuideStatus::ARCHIVED;
    }
}
