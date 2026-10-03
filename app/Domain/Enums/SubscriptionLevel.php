<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum SubscriptionLevel: string
{
    case WATCHING = 'watching';
    case TRACKING = 'tracking';
    case NORMAL = 'normal';
    case MUTED = 'muted';

    public function label(): string
    {
        return match ($this) {
            self::WATCHING => 'threads.subscription.watching',
            self::TRACKING => 'threads.subscription.tracking',
            self::NORMAL => 'threads.subscription.normal',
            self::MUTED => 'threads.subscription.muted',
        };
    }

    public static function fromValue(string $value): self
    {
        return match ($value) {
            'tracking' => self::TRACKING,
            'normal' => self::NORMAL,
            'muted' => self::MUTED,
            default => self::WATCHING,
        };
    }
}
