<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Domain;

final class AnimeEmote
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public ?int $categoryId = null,
        public string $code = '',
        public string $name = '',
        public string $type = 'emoji',
        public string $url = '',
        public ?string $thumbnailUrl = null,
        public int $width = 32,
        public int $height = 32,
        public bool $isAnimated = false,
        public bool $isActive = true,
        public int $orderNum = 0,
        public string $createdAt = '',
        public string $updatedAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'category_id' => $this->categoryId,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'url' => $this->url,
            'thumbnail_url' => $this->thumbnailUrl,
            'width' => $this->width,
            'height' => $this->height,
            'is_animated' => $this->isAnimated,
            'is_active' => $this->isActive,
            'order_num' => $this->orderNum,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
