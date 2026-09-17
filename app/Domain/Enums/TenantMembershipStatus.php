<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum TenantMembershipStatus: int
{
    case PENDING = 0;
    case ACTIVE = 1;
    case SUSPENDED = 2;
    case REVOKED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'tenant_membership.status.pending',
            self::ACTIVE => 'tenant_membership.status.active',
            self::SUSPENDED => 'tenant_membership.status.suspended',
            self::REVOKED => 'tenant_membership.status.revoked',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ACTIVE => 'active',
            self::SUSPENDED => 'suspended',
            self::REVOKED => 'revoked',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'active' => self::ACTIVE,
            'suspended' => self::SUSPENDED,
            'revoked' => self::REVOKED,
            default => throw new InvalidArgumentException("Unknown tenant membership status: {$value}"),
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
            throw new InvalidArgumentException("Invalid tenant membership status integer: {$value}");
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
