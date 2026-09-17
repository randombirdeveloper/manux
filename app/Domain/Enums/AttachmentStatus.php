<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum AttachmentStatus: int
{
    case PENDING = 0;
    case ACTIVE = 1;
    case REJECTED = 2;
    case DELETED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'attachment.status.pending',
            self::ACTIVE => 'attachment.status.active',
            self::REJECTED => 'attachment.status.rejected',
            self::DELETED => 'attachment.status.deleted',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ACTIVE => 'active',
            self::REJECTED => 'rejected',
            self::DELETED => 'deleted',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'active' => self::ACTIVE,
            'rejected' => self::REJECTED,
            'deleted' => self::DELETED,
            default => throw new InvalidArgumentException("Unknown attachment status: {$value}"),
        };
    }

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (is_int($value) || ctype_digit(ltrim((string)$value, '-'))) {
            $status = self::tryFrom((int)$value);
            if ($status !== null) {
                return $status;
            }
            throw new InvalidArgumentException("Invalid attachment status integer: {$value}");
        }

        return self::fromLegacyString((string)$value);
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

    
    public static function values(): array
    {
        return array_map(fn(self $case) => $case->value, self::cases());
    }

    
    public static function legacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->toLegacyString()] = $case->value;
        }
        return $map;
    }

    
    public static function intToLegacyStringMap(): array
    {
        $map = [];
        foreach (self::cases() as $case) {
            $map[$case->value] = $case->toLegacyString();
        }
        return $map;
    }
}
