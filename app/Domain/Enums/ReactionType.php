<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum ReactionType: string
{
    case LIKE = 'like';
    case LOVE = 'love';
    case INSIGHTFUL = 'insightful';
    case FUNNY = 'funny';
    case CELEBRATE = 'celebrate';
    case SUPPORT = 'support';

    public static function isValid(string $type): bool
    {
        return self::tryFrom($type) !== null;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
