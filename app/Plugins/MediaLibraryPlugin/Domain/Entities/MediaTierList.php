<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;

class MediaTierList
{
    private ?MediaTierTemplate $template = null;

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $userId,
        private ?int $templateId,
        private string $title,
        private string $slug,
        private ?string $description,
        private MediaVisibility $visibility,
        private ?string $coverImagePath,
        private ?int $coverEntryId,
        private array $tiers,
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

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getTemplateId(): ?int
    {
        return $this->templateId;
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

    public function getVisibility(): MediaVisibility
    {
        return $this->visibility;
    }

    public function setVisibility(MediaVisibility $visibility): void
    {
        $this->visibility = $visibility;
    }

    public function getCoverImagePath(): ?string
    {
        return $this->coverImagePath;
    }

    public function setCoverImagePath(?string $coverImagePath): void
    {
        $this->coverImagePath = $coverImagePath;
    }

    public function getCoverEntryId(): ?int
    {
        return $this->coverEntryId;
    }

    public function setCoverEntryId(?int $coverEntryId): void
    {
        $this->coverEntryId = $coverEntryId;
    }

    public function getTiers(): array
    {
        return $this->tiers;
    }

    public function setTiers(array $tiers): void
    {
        $this->tiers = $tiers;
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

    public function getTemplate(): ?MediaTierTemplate
    {
        return $this->template;
    }

    public function setTemplate(?MediaTierTemplate $template): void
    {
        $this->template = $template;
    }
}
