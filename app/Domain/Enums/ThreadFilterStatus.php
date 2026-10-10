<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum ThreadFilterStatus: string
{
    case PINNED = 'pinned';
    case SOLVED = 'solved';
    case UNSOLVED = 'unsolved';
    case LOCKED = 'locked';
    case UNLOCKED = 'unlocked';

    public function labelKey(): string
    {
        return match ($this) {
            self::PINNED => 'theme.discussions.status_pinned',
            self::SOLVED => 'theme.discussions.status_solved',
            self::UNSOLVED => 'theme.discussions.status_unsolved',
            self::LOCKED => 'theme.discussions.status_locked',
            self::UNLOCKED => 'theme.discussions.status_unlocked',
        };
    }

    public static function tryFromQuery(?string $value): ?self
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return self::tryFrom(strtolower(trim($value)));
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
