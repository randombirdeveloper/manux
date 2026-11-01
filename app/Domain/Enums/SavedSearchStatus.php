<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;
use InvalidArgumentException;

enum SavedSearchStatus: int
{
    use IntStatusEnumTrait;

    case DISABLED = 0;
    case ACTIVE = 1;
    case PAUSED = 2;

    public function label(): string
    {
        return match ($this) {
            self::DISABLED => 'saved_search.status.disabled',
            self::ACTIVE => 'saved_search.status.active',
            self::PAUSED => 'saved_search.status.paused',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'disabled', 'inactive' => self::DISABLED,
            'active', 'enabled' => self::ACTIVE,
            'paused' => self::PAUSED,
            default => throw new InvalidArgumentException("Unknown saved search status: {$value}"),
        };
    }
}
