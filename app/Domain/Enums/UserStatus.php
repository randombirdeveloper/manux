<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum UserStatus: int
{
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
        if ($value instanceof self) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? self::ACTIVE : self::PENDING;
        }

        $intValue = filter_var($value, FILTER_VALIDATE_INT);
        if ($intValue === false) {
            throw new InvalidArgumentException("user.status.invalid_value");
        }

        $status = self::tryFrom($intValue);
        if ($status === null) {
            throw new InvalidArgumentException("user.status.invalid_range");
        }

        return $status;
    }

    public static function values(): array
    {
        return array_map(fn(self $case) => $case->value, self::cases());
    }
}
