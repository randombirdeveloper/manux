<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum FriendshipStatus: int
{
    case PENDING = 0;
    case ACCEPTED = 1;
    case REJECTED = 2;
    case BLOCKED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'friendship.status.pending',
            self::ACCEPTED => 'friendship.status.accepted',
            self::REJECTED => 'friendship.status.rejected',
            self::BLOCKED => 'friendship.status.blocked',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ACCEPTED => 'accepted',
            self::REJECTED => 'rejected',
            self::BLOCKED => 'blocked',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'accepted' => self::ACCEPTED,
            'rejected' => self::REJECTED,
            'blocked' => self::BLOCKED,
            default => throw new InvalidArgumentException("Unknown friendship status: {$value}"),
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
            throw new InvalidArgumentException("Invalid friendship status integer: {$value}");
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
        return array_map(fn (self $case) => $case->value, self::cases());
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
