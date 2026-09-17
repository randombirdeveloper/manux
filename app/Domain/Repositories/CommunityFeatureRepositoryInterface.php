<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface CommunityFeatureRepositoryInterface
{
    public function isEnabled(string $featureKey, string $tenantId = 'default'): bool;

    public function setFeature(string $featureKey, bool $enabled, string $tenantId = 'default'): void;
}
