<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum ClubStatus: int
{
    use IntStatusEnumTrait;

    case DRAFT = 0;
    case PENDING = 1;
    case ACTIVE = 2;
    case REJECTED = 3;
    case ARCHIVED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'clubs.status.draft',
            self::PENDING => 'clubs.status.pending',
            self::ACTIVE => 'clubs.status.active',
            self::REJECTED => 'clubs.status.rejected',
            self::ARCHIVED => 'clubs.status.archived',
        };
    }
}
