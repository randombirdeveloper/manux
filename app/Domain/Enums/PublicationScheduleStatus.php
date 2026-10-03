<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum PublicationScheduleStatus: int
{
    case PENDING = 0;
    case PUBLISHED = 1;
    case FAILED = 2;
    case CANCELLED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'publication.status.pending',
            self::PUBLISHED => 'publication.status.published',
            self::FAILED => 'publication.status.failed',
            self::CANCELLED => 'publication.status.cancelled',
        };
    }

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value) && !ctype_digit(ltrim($value, '-'))) {
            return match (strtolower(trim($value))) {
                'pending' => self::PENDING,
                'published' => self::PUBLISHED,
                'failed' => self::FAILED,
                'cancelled', 'canceled' => self::CANCELLED,
                default => throw new InvalidArgumentException("publication.status.invalid_value"),
            };
        }

        $intValue = filter_var($value, FILTER_VALIDATE_INT);
        if ($intValue === false) {
            throw new InvalidArgumentException("publication.status.invalid_value");
        }

        $status = self::tryFrom($intValue);
        if ($status === null) {
            throw new InvalidArgumentException("publication.status.invalid_range");
        }

        return $status;
    }

    public static function tryFromValue(int|string|self|null $value): ?self
    {
        if ($value === null) {
            return null;
        }
        try {
            return self::fromValue($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
