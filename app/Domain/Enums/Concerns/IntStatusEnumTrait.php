<?php

declare(strict_types=1);

namespace App\Domain\Enums\Concerns;

use InvalidArgumentException;

trait IntStatusEnumTrait
{
    public function toLegacyString(): string
    {
        return strtolower($this->name);
    }

    public static function fromLegacyString(string $value): self
    {
        $normalized = strtolower(trim($value));
        if ($normalized === 'canceled') {
            $normalized = 'cancelled';
        }
        foreach (self::cases() as $case) {
            if (strtolower($case->name) === $normalized) {
                return $case;
            }
        }

        throw new InvalidArgumentException("Unknown status: {$value}");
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

            throw new InvalidArgumentException("Invalid status integer: {$value}");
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
        return array_map(static fn (self $case): int => $case->value, self::cases());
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
