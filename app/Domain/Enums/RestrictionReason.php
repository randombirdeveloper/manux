<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RestrictionReason: string
{
    case GUEST = 'guest';
    case BIRTHDAY_MISSING = 'birthday_missing';
    case UNDERAGE = 'underage';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
