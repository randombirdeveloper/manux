<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum TenantMembershipStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    case REVOKED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'tenant_membership.status.pending',
            self::ACTIVE => 'tenant_membership.status.active',
            self::SUSPENDED => 'tenant_membership.status.suspended',
            self::REVOKED => 'tenant_membership.status.revoked',
        };
    }
}
