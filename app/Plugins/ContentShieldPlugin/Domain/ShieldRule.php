<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

final class ShieldRule
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public int $categoryId = 0,
        public string $pattern = '',
        public string $matchType = 'normalized',
        public ?int $severityOverride = null,
        public bool $isActive = true,
        public string $createdAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'category_id' => $this->categoryId,
            'pattern' => $this->pattern,
            'match_type' => $this->matchType,
            'severity_override' => $this->severityOverride,
            'is_active' => $this->isActive,
            'created_at' => $this->createdAt,
        ];
    }
}
