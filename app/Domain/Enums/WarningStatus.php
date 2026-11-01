<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum WarningStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case ACTIVE = 1;
    case EXPIRED = 2;
    case REVOKED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'warning.status.pending',
            self::ACTIVE => 'warning.status.active',
            self::EXPIRED => 'warning.status.expired',
            self::REVOKED => 'warning.status.revoked',
        };
    }
}
