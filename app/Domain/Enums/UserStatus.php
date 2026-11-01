<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;
use InvalidArgumentException;

enum UserStatus: int
{
    use IntStatusEnumTrait {
        fromValue as private fromTraitValue;
    }

    case PENDING = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    case BANNED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'user.status.pending',
            self::ACTIVE => 'user.status.active',
            self::SUSPENDED => 'user.status.suspended',
            self::BANNED => 'user.status.banned',
        };
    }

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }

    public static function fromValue(int|string|bool|self $value): self
    {
        if (is_bool($value)) {
            return $value ? self::ACTIVE : self::PENDING;
        }

        return self::fromTraitValue($value);
    }

    public static function tryFromValue(int|string|bool|self|null $value): ?self
    {
        if ($value === null) {
            return null;
        }
        try {
            return self::fromValue($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
