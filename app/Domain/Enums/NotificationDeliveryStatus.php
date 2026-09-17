<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum NotificationDeliveryStatus: int
{
    case PENDING = 0;
    case SENT = 1;
    case FAILED = 2;
    case SKIPPED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'notification_delivery.status.pending',
            self::SENT => 'notification_delivery.status.sent',
            self::FAILED => 'notification_delivery.status.failed',
            self::SKIPPED => 'notification_delivery.status.skipped',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::SENT => 'sent',
            self::FAILED => 'failed',
            self::SKIPPED => 'skipped',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'sent' => self::SENT,
            'failed' => self::FAILED,
            'skipped' => self::SKIPPED,
            default => throw new InvalidArgumentException("Unknown notification delivery status: {$value}"),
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
            throw new InvalidArgumentException("Invalid notification delivery status integer: {$value}");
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
