<?php

declare(strict_types=1);

namespace App\Core\Routing\Contracts;

interface RouteLocalizationPolicyProviderInterface
{
    public function findByTenantId(string $tenantId): ?RouteLocalizationPolicyInterface;
}
