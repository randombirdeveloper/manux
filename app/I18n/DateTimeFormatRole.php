<?php

declare(strict_types=1);

namespace App\I18n;

enum DateTimeFormatRole: string
{
    case DATE = 'date';
    case DATE_TIME = 'date_time';
    case TIME = 'time';
    case RELATIVE = 'relative';
    case MACHINE = 'machine';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::DATE_TIME;
        }

        return self::tryFrom(trim($value)) ?? self::DATE_TIME;
    }
}
