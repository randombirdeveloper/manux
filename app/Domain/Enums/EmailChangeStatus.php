<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum EmailChangeStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case VERIFIED = 1;
    case EXPIRED = 2;
    case CANCELLED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'user.email_change.status.pending',
            self::VERIFIED => 'user.email_change.status.verified',
            self::EXPIRED => 'user.email_change.status.expired',
            self::CANCELLED => 'user.email_change.status.cancelled',
        };
    }
}
