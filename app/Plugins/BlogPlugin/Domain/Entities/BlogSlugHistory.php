<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

class BlogSlugHistory
{
    public function __construct(
        private ?int $id,
        private string $tenantId,
        private ?int $postId,
        private string $oldSlug,
        private string $newSlug,
        private string $entityType,
        private string $createdAt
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

    public function getPostId(): ?int
    {
        return $this->postId;
    }

    public function getOldSlug(): string
    {
        return $this->oldSlug;
    }

    public function getNewSlug(): string
    {
        return $this->newSlug;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'post_id' => $this->postId,
            'old_slug' => $this->oldSlug,
            'new_slug' => $this->newSlug,
            'entity_type' => $this->entityType,
            'created_at' => $this->createdAt,
        ];
    }
}
