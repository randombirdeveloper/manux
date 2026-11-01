<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RestrictionReason: string
{
    case GUEST = 'guest';
    case BIRTHDAY_MISSING = 'birthday_missing';
    case UNDERAGE = 'underage';
    case PLUGIN_DISABLED = 'plugin_disabled';
    case INVALID_BIRTHDAY = 'invalid_birthday';

    public static function fromValue(string|self $value): self
    {
        return $value instanceof self ? $value : self::from(strtolower(trim($value)));
    }

    public static function tryFromValue(string|self|null $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $value instanceof self ? $value : self::tryFrom(strtolower(trim($value)));
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
