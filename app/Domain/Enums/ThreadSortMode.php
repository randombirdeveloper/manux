<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum ThreadSortMode: string
{
    case ACTIVITY = 'activity';
    case NEWEST = 'newest';
    case OLDEST = 'oldest';
    case REPLIES = 'replies';
    case VIEWS = 'views';

    public function labelKey(): string
    {
        return match ($this) {
            self::ACTIVITY => 'theme.discussions.sort_activity',
            self::NEWEST => 'theme.discussions.sort_newest',
            self::OLDEST => 'theme.discussions.sort_oldest',
            self::REPLIES => 'theme.discussions.sort_replies',
            self::VIEWS => 'theme.discussions.sort_views',
        };
    }

    public static function tryFromQuery(?string $value, self $default = self::ACTIVITY): self
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        return self::tryFrom(strtolower(trim($value))) ?? $default;
    }

    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
