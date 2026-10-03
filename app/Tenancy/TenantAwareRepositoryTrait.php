<?php

declare(strict_types=1);

namespace App\Tenancy;

trait TenantAwareRepositoryTrait
{
    public function getTenantId(): string
    {
        return TenantContext::getTenantId();
    }

    public function applyTenantScope(array $criteria): array
    {
        if (array_key_exists('tenant_id', $criteria)) {
            return $criteria;
        }

        $tenant = $this->getTenantId();
        if ($tenant !== '' && $tenant !== 'global') {
            $criteria['tenant_id'] = $tenant;
        }

        return $criteria;
    }
}
