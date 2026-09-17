<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum TenantStatus: int
{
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

    public function toLegacyString(): string
    {
        return match ($this) {
            self::INACTIVE => 'inactive',
            self::ACTIVE => 'active',
            self::SUSPENDED => 'suspended',
            self::ARCHIVED => 'archived',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'inactive' => self::INACTIVE,
            'active' => self::ACTIVE,
            'suspended' => self::SUSPENDED,
            'archived' => self::ARCHIVED,
            default => throw new InvalidArgumentException("Unknown tenant status: {$value}"),
        };
    }

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value) || ctype_digit(ltrim((string)$value, '-'))) {
            $status = self::tryFrom((int)$value);
            if ($status !== null) {
                return $status;
            }
            throw new InvalidArgumentException("Invalid tenant status integer: {$value}");
        }

        return self::fromLegacyString((string)$value);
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

    
    public static function values(): array
    {
        return array_map(fn(self $case) => $case->value, self::cases());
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
