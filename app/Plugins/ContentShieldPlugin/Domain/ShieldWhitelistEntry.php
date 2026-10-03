<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

final class ShieldWhitelistEntry
{
    public function __construct(
        public ?int $id = null,
        public string $tenantId = 'default',
        public string $word = '',
        public ?string $reason = null,
        public string $createdAt = ''
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenantId,
            'word' => $this->word,
            'reason' => $this->reason,
            'created_at' => $this->createdAt,
        ];
    }
}
