<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum TenantStatus: int
{
    use IntStatusEnumTrait;

    case INACTIVE = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    case ARCHIVED = 3;

    public function label(): string
    {
        return match ($this) {
            self::INACTIVE => 'tenant.status.inactive',
            self::ACTIVE => 'tenant.status.active',
            self::SUSPENDED => 'tenant.status.suspended',
            self::ARCHIVED => 'tenant.status.archived',
        };
    }
}
