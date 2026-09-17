<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum NewsletterCampaignStatus: int
{
    case DRAFT = 0;
    case QUEUED = 1;
    case SENDING = 2;
    case COMPLETED = 3;
    case FAILED = 4;

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'newsletter.status.draft',
            self::QUEUED => 'newsletter.status.queued',
            self::SENDING => 'newsletter.status.sending',
            self::COMPLETED => 'newsletter.status.completed',
            self::FAILED => 'newsletter.status.failed',
        };
    }

    public function toLegacyString(): string
    {
        return match ($this) {
            self::DRAFT => 'draft',
            self::QUEUED => 'queued',
            self::SENDING => 'sending',
            self::COMPLETED => 'completed',
            self::FAILED => 'failed',
        };
    }

    public static function fromLegacyString(string $value): self
    {
        return match (strtolower(trim($value))) {
            'draft' => self::DRAFT,
            'queued' => self::QUEUED,
            'sending' => self::SENDING,
            'completed' => self::COMPLETED,
            'failed' => self::FAILED,
            default => throw new InvalidArgumentException("Unknown newsletter campaign status: {$value}"),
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
            throw new InvalidArgumentException("Invalid newsletter campaign status integer: {$value}");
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
