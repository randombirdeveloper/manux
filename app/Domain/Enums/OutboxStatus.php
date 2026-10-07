<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum OutboxStatus: int
{
    case PENDING = 0;
    case PROCESSED = 1;
    case FAILED = 2;
    case PROCESSING = 3;
    case DEAD_LETTER = 4;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'outbox.status.pending',
            self::PROCESSED => 'outbox.status.processed',
            self::FAILED => 'outbox.status.failed',
            self::PROCESSING => 'outbox.status.processing',
            self::DEAD_LETTER => 'outbox.status.dead_letter',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::PROCESSED => 'processed',
            self::FAILED => 'failed',
            self::PROCESSING => 'processing',
            self::DEAD_LETTER => 'dead_letter',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'processed' => self::PROCESSED,
            'failed' => self::FAILED,
            'processing' => self::PROCESSING,
            'dead_letter', 'quarantine' => self::DEAD_LETTER,
            default => throw new InvalidArgumentException("Unknown outbox status: {$value}"),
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
            throw new InvalidArgumentException("Invalid outbox status integer: {$value}");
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
