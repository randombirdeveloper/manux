<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Domain\Enums;

use ValueError;

enum FeedSourceType: string
{
    case ALL = 'all';
    case FORUM = 'forum';
    case BLOG = 'blog';

    public static function fromValue(string|int $value): self
    {
        $normalized = strtolower(trim((string)$value));
        return self::tryFrom($normalized) ?? throw new ValueError($normalized);
    }

    public static function tryFromValue(string|int|null $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::tryFrom(strtolower(trim((string)$value)));
    }

    public static function fromOrDefault(string|int|null $value, self $default = self::ALL): self
    {
        return self::tryFromValue($value) ?? $default;
    }

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
