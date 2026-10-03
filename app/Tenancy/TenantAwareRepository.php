<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Tenancy\Contracts\TenantAwareRepositoryInterface;

class TenantAwareRepository implements TenantAwareRepositoryInterface
{
    use TenantAwareRepositoryTrait;
}
