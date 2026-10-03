<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Domain;

final class AnimeEmoteCategory
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public string $name = '',
        public string $slug = '',
        public ?string $icon = null,
        public int $orderNum = 0,
        public bool $isActive = true,
        public string $createdAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'order_num' => $this->orderNum,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
        ];
    }
}
