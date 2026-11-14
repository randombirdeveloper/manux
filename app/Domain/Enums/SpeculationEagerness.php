<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum SpeculationEagerness: string
{
    case Conservative = 'conservative';
    case Moderate = 'moderate';
    case Eager = 'eager';
    case Immediate = 'immediate';

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::from((string) $value);
    }

    public static function tryFromValue(int|string|self|null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return self::from((string) $value);
        } catch (ValueError) {
            return null;
        }
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

