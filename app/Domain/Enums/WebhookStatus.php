<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\Enums\Concerns\IntStatusEnumTrait;
use InvalidArgumentException;

enum WebhookStatus: int
{
    use IntStatusEnumTrait;

    case INACTIVE = 0;
    case ACTIVE = 1;

    public function label(): string
    {
        return match ($this) {
            self::INACTIVE => 'webhook.status.inactive',
            self::ACTIVE => 'webhook.status.active',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'inactive', 'disabled' => self::INACTIVE,
            'active', 'enabled' => self::ACTIVE,
            default => throw new InvalidArgumentException("Unknown webhook status: {$value}"),
        };
    }
}
