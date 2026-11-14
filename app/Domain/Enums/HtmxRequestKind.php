<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum HtmxRequestKind: string
{
    case Full = 'full';
    case Boosted = 'boosted';
    case HistoryRestore = 'history_restore';
    case Fragment = 'fragment';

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
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases()
        );
    }
}

