<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;

class BlogTag
{
    private int $postCount = 0;

    public function __construct(
        private ?int $id,
        private string $tenantId,
        private string $name,
        private string $slug,
        private string $color,
        private BlogTagStyle $style,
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getColor(): string
    {
        return $this->color;
    }

    public function setColor(string $color): void
    {
        $this->color = $color;
    }

    public function getStyle(): BlogTagStyle
    {
        return $this->style;
    }

    public function setStyle(BlogTagStyle $style): void
    {
        $this->style = $style;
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

    public function getPostCount(): int
    {
        return $this->postCount;
    }

    public function setPostCount(int $count): void
    {
        $this->postCount = $count;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'slug' => $this->slug,
            'color' => $this->color,
            'style' => $this->style->value,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
            'post_count' => $this->postCount,
        ];
    }
}
