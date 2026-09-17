<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum ReportStatus: int
{
    case PENDING = 0;
    case INVESTIGATING = 1;
    case RESOLVED = 2;
    case DISMISSED = 3;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'report.status.pending',
            self::INVESTIGATING => 'report.status.investigating',
            self::RESOLVED => 'report.status.resolved',
            self::DISMISSED => 'report.status.dismissed',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::INVESTIGATING => 'investigating',
            self::RESOLVED => 'resolved',
            self::DISMISSED => 'dismissed',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'pending' => self::PENDING,
            'investigating' => self::INVESTIGATING,
            'resolved' => self::RESOLVED,
            'dismissed' => self::DISMISSED,
            default => throw new InvalidArgumentException("Unknown report status: {$value}"),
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
            throw new InvalidArgumentException("Invalid report status integer: {$value}");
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
