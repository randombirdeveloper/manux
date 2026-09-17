<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\KnowledgeGuideRevisionStatus;

final class KnowledgeGuideRevision
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $guide_id = 0;
    public int $revision_number = 1;
    public string $title = '';
    public string $slug = '';
    public string $summary = '';
    public string $body = '';
    public int $author_id = 0;
    public ?int $reviewed_by = null;
    public ?string $review_notes = null;
    public int $status = 0;
    public ?string $published_at = null;
    public string $created_at = '';

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = KnowledgeGuideRevisionStatus::DRAFT->value;
    }

    public function getStatus(): KnowledgeGuideRevisionStatus
    {
        return KnowledgeGuideRevisionStatus::fromValue($this->status);
    }

    public function setStatus(int|string|KnowledgeGuideRevisionStatus $status): void
    {
        $this->status = KnowledgeGuideRevisionStatus::fromValue($status)->value;
    }

    public function isPublished(): bool
    {
        return $this->getStatus() === KnowledgeGuideRevisionStatus::PUBLISHED;
    }

    public function isDraft(): bool
    {
        return $this->getStatus() === KnowledgeGuideRevisionStatus::DRAFT;
    }

    public function isReview(): bool
    {
        return $this->getStatus() === KnowledgeGuideRevisionStatus::REVIEW;
    }

    public function isRejected(): bool
    {
        return $this->getStatus() === KnowledgeGuideRevisionStatus::REJECTED;
    }

    public function isArchived(): bool
    {
        return $this->getStatus() === KnowledgeGuideRevisionStatus::ARCHIVED;
    }
}
