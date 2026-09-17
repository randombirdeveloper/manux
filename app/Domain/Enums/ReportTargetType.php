<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum ReportTargetType: string
{
    case POST = 'post';
    case THREAD = 'thread';
    case USER = 'user';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::POST;
        }

        return self::tryFrom(trim($value)) ?? self::POST;
    }
}
