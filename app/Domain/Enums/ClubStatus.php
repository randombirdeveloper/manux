<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum ClubStatus: int
{
    case DRAFT = 0;
    case PENDING = 1;
    case ACTIVE = 2;
    case REJECTED = 3;
    case ARCHIVED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'clubs.status.draft',
            self::PENDING => 'clubs.status.pending',
            self::ACTIVE => 'clubs.status.active',
            self::REJECTED => 'clubs.status.rejected',
            self::ARCHIVED => 'clubs.status.archived',
        };
    }

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_string($value) && !ctype_digit(ltrim($value, '-'))) {
            return match (strtolower(trim($value))) {
                'draft' => self::DRAFT,
                'pending' => self::PENDING,
                'active' => self::ACTIVE,
                'rejected' => self::REJECTED,
                'archived' => self::ARCHIVED,
                default => throw new InvalidArgumentException("clubs.status.invalid_value"),
            };
        }

        $intValue = filter_var($value, FILTER_VALIDATE_INT);
        if ($intValue === false) {
            throw new InvalidArgumentException("clubs.status.invalid_value");
        }

        $status = self::tryFrom($intValue);
        if ($status === null) {
            throw new InvalidArgumentException("clubs.status.invalid_range");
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
