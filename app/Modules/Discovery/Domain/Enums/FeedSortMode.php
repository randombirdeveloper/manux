<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Domain\Enums;

use ValueError;

enum FeedSortMode: string
{
    case FOR_YOU = 'for_you';
    case LATEST = 'latest';
    case POPULAR = 'popular';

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

    public static function fromOrDefault(string|int|null $value, self $default = self::FOR_YOU): self
    {
        return self::tryFromValue($value) ?? $default;
    }

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
