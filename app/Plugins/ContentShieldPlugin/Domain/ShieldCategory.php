<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

final class ShieldCategory
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public string $name = '',
        public string $slug = '',
        public string $defaultAction = 'warning_card',
        public int $severity = 5,
        public string $badgeColor = 'rose',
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
            'default_action' => $this->defaultAction,
            'severity' => $this->severity,
            'badge_color' => $this->badgeColor,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
        ];
    }
}
