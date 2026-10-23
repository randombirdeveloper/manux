<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum ApiVersion: string
{
    case V1 = 'v1';
    case V2 = 'v2';
    case V3 = 'v3';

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

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function isDeprecated(): bool
    {
        return match ($this) {
            self::V1, self::V2 => true,
            self::V3 => false,
        };
    }
}
