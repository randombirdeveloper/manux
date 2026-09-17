<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class CommunityFeature
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public string $feature_key = '';
    public int $is_enabled = 0;
    public string $updated_at = '';

    public function isEnabled(): bool
    {
        return $this->is_enabled === 1;
    }
}
