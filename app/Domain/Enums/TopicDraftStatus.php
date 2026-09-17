<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum TopicDraftStatus: int
{
    case SAVED = 0;
    case ACTIVE = 1;
    case PUBLISHED = 2;
    case DISCARDED = 3;

    public function label(): string
    {
        return match ($this) {
            self::SAVED => 'draft.status.saved',
            self::ACTIVE => 'draft.status.active',
            self::PUBLISHED => 'draft.status.published',
            self::DISCARDED => 'draft.status.discarded',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::SAVED => 'saved',
            self::ACTIVE => 'active',
            self::PUBLISHED => 'published',
            self::DISCARDED => 'discarded',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'saved' => self::SAVED,
            'active' => self::ACTIVE,
            'published' => self::PUBLISHED,
            'discarded' => self::DISCARDED,
            default => throw new InvalidArgumentException("Unknown topic draft status: {$value}"),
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
            throw new InvalidArgumentException("Invalid topic draft status integer: {$value}");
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
