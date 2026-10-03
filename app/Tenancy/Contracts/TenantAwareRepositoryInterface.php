<?php

declare(strict_types=1);

namespace App\Tenancy\Contracts;

interface TenantAwareRepositoryInterface
{
    public function getTenantId(): string;

    public function applyTenantScope(array $criteria): array;
}
