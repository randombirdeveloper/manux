<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum SavedSearchStatus: int
{
    case DISABLED = 0;
    case ACTIVE = 1;
    case PAUSED = 2;

    public function label(): string
    {
        return match ($this) {
            self::DISABLED => 'saved_search.status.disabled',
            self::ACTIVE => 'saved_search.status.active',
            self::PAUSED => 'saved_search.status.paused',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::DISABLED => 'disabled',
            self::ACTIVE => 'active',
            self::PAUSED => 'paused',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'disabled', 'inactive' => self::DISABLED,
            'active', 'enabled' => self::ACTIVE,
            'paused' => self::PAUSED,
            default => throw new InvalidArgumentException("Unknown saved search status: {$value}"),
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
            throw new InvalidArgumentException("Invalid saved search status integer: {$value}");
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
            'disabled' => self::DISABLED->value,
            'active' => self::ACTIVE->value,
            'paused' => self::PAUSED->value,
        ];
    }

    
    public static function intToLegacyStringMap(): array
    {
        return [
            self::DISABLED->value => 'disabled',
            self::ACTIVE->value => 'active',
            self::PAUSED->value => 'paused',
        ];
    }
}
