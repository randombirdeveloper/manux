<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;

class MediaTierTemplate
{
    public function __construct(
        private ?int $id,
        private ?string $tenantId,
        private int $createdBy,
        private string $title,
        private string $slug,
        private ?string $description,
        private string $category,
        private array $defaultTiers,
        private array $entryPool,
        private TierTemplateStatus $status,
        private ?int $approvedBy,
        private ?string $approvedAt,
        private ?string $rejectionReason,
        private int $usageCount,
        private string $createdAt,
        private string $updatedAt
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

    public function getTenantId(): ?string
    {
        return $this->tenantId;
    }

    public function isSystem(): bool
    {
        return $this->tenantId === null || $this->tenantId === 'default';
    }

    public function getCreatedBy(): int
    {
        return $this->createdBy;
    }

    public function getTitle(): string
    {
        return localized_value($this->title);
    }

    public function getRawTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getDescription(): ?string
    {
        return $this->description !== null ? localized_value($this->description) : null;
    }

    public function getRawDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getDefaultTiers(): array
    {
        return $this->defaultTiers;
    }

    public function setDefaultTiers(array $defaultTiers): void
    {
        $this->defaultTiers = $defaultTiers;
    }

    public function getEntryPool(): array
    {
        return $this->entryPool;
    }

    public function setEntryPool(array $entryPool): void
    {
        $this->entryPool = $entryPool;
    }

    public function getStatus(): TierTemplateStatus
    {
        return $this->status;
    }

    public function setStatus(TierTemplateStatus $status): void
    {
        $this->status = $status;
    }

    public function getApprovedBy(): ?int
    {
        return $this->approvedBy;
    }

    public function setApprovedBy(?int $approvedBy): void
    {
        $this->approvedBy = $approvedBy;
    }

    public function getApprovedAt(): ?string
    {
        return $this->approvedAt;
    }

    public function setApprovedAt(?string $approvedAt): void
    {
        $this->approvedAt = $approvedAt;
    }

    public function getRejectionReason(): ?string
    {
        return $this->rejectionReason;
    }

    public function setRejectionReason(?string $rejectionReason): void
    {
        $this->rejectionReason = $rejectionReason;
    }

    public function getUsageCount(): int
    {
        return $this->usageCount;
    }

    public function incrementUsageCount(): void
    {
        $this->usageCount++;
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
}
