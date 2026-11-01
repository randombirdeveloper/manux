<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;

enum FriendshipStatus: int
{
    use IntStatusEnumTrait;

    case PENDING = 0;
    case ACCEPTED = 1;
    case REJECTED = 2;
    case BLOCKED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'friendship.status.pending',
            self::ACCEPTED => 'friendship.status.accepted',
            self::REJECTED => 'friendship.status.rejected',
            self::BLOCKED => 'friendship.status.blocked',
        };
    }
}
