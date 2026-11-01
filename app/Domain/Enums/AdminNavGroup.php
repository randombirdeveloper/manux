<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum AdminNavGroup: string
{
    case GENERAL = 'general';
    case CONTENT = 'content';
    case MEMBERS = 'members';
    case APPEARANCE = 'appearance';
    case COMMUNICATION = 'communication';
    case SYSTEM = 'system';

    public static function fromValue(string|int $value): self
    {
        $normalized = strtolower(trim((string)$value));
        return self::tryFrom($normalized) ?? throw new ValueError($normalized);
    }

    public static function tryFromValue(string|int|null $value): ?self
    {
        if ($value === null) {
            return null;
        }

        return self::tryFrom(strtolower(trim((string)$value)));
    }

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::GENERAL => 'admin.nav.general',
            self::CONTENT => 'admin.nav.content',
            self::MEMBERS => 'admin.nav.members',
            self::APPEARANCE => 'admin.nav.appearance',
            self::COMMUNICATION => 'admin.nav.communication',
            self::SYSTEM => 'admin.nav.system',
        };
    }

    public function order(): int
    {
        return match ($this) {
            self::GENERAL => 10,
            self::CONTENT => 20,
            self::MEMBERS => 30,
            self::APPEARANCE => 40,
            self::COMMUNICATION => 50,
            self::SYSTEM => 60,
        };
    }
}
