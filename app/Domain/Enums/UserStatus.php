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

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ACTIVE => 'active',
            self::SUSPENDED => 'suspended',
            self::BANNED => 'banned',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'active' => self::ACTIVE,
            'suspended' => self::SUSPENDED,
            'banned' => self::BANNED,
            default => throw new InvalidArgumentException("Unknown user status: {$value}"),
        };
    }

    public static function fromValue(int|string|bool|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? self::ACTIVE : self::PENDING;
        }

        if (is_string($value) && !ctype_digit(ltrim($value, '-'))) {
            return self::fromLegacyString($value);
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

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }

    public static function legacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->toLegacyString()] = $case->value;
        }
        return $map;
    }

    public static function intToLegacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = $case->toLegacyString();
        }
        return $map;
    }
}
