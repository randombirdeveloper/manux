<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum ApiEnvelopeStatus: string
{
    case SUCCESS = 'success';
    case ERROR = 'error';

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
}
