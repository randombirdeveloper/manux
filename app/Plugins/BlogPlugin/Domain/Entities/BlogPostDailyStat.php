<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Entities;

class BlogPostDailyStat
{
    public function __construct(
        private ?int $id,
        private string $tenantId,
        private int $postId,
        private string $statDate,
        private int $viewsCount,
        private int $uniqueIps,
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

    public function getPostId(): int
    {
        return $this->postId;
    }

    public function getStatDate(): string
    {
        return $this->statDate;
    }

    public function getViewsCount(): int
    {
        return $this->viewsCount;
    }

    public function setViewsCount(int $count): void
    {
        $this->viewsCount = $count;
    }

    public function getUniqueIps(): int
    {
        return $this->uniqueIps;
    }

    public function setUniqueIps(int $uniqueIps): void
    {
        $this->uniqueIps = $uniqueIps;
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

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'post_id' => $this->postId,
            'stat_date' => $this->statDate,
            'views_count' => $this->viewsCount,
            'unique_ips' => $this->uniqueIps,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
