<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum EmailChangeStatus: int
{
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

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value) && !ctype_digit(ltrim($value, '-'))) {
            return match (strtolower(trim($value))) {
                'pending' => self::PENDING,
                'verified' => self::VERIFIED,
                'expired' => self::EXPIRED,
                'cancelled', 'canceled' => self::CANCELLED,
                default => throw new InvalidArgumentException("user.email_change.status.invalid_value"),
            };
        }

        $intValue = filter_var($value, FILTER_VALIDATE_INT);
        if ($intValue === false) {
            throw new InvalidArgumentException("user.email_change.status.invalid_value");
        }

        $status = self::tryFrom($intValue);
        if ($status === null) {
            throw new InvalidArgumentException("user.email_change.status.invalid_range");
        }

        return $status;
    }

    public static function tryFromValue(int|string|self|null $value): ?self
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
