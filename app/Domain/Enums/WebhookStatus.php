<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum WebhookStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;

    public function label(): string
    {
        return match ($this) {
            self::INACTIVE => 'webhook.status.inactive',
            self::ACTIVE => 'webhook.status.active',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::INACTIVE => 'inactive',
            self::ACTIVE => 'active',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'inactive', 'disabled' => self::INACTIVE,
            'active', 'enabled' => self::ACTIVE,
            default => throw new InvalidArgumentException("Unknown webhook status: {$value}"),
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
            throw new InvalidArgumentException("Invalid webhook status integer: {$value}");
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
        return [
            'inactive' => self::INACTIVE->value,
            'active' => self::ACTIVE->value,
        ];
    }

    
    public static function intToLegacyStringMap(): array
    {
        return [
            self::INACTIVE->value => 'inactive',
            self::ACTIVE->value => 'active',
        ];
    }
}
