<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Enums;

enum SecurityPolicyMode: string
{
    case STRICT = 'strict';
    case BALANCED = 'balanced';
    case MONITOR = 'monitor';

    public function labelKey(): string
    {
        return match ($this) {
            self::STRICT => 'sessions.policy_mode_strict',
            self::BALANCED => 'sessions.policy_mode_balanced',
            self::MONITOR => 'sessions.policy_mode_monitor',
        };
    }

    public function enforcesDeviceBinding(): bool
    {
        return $this === self::STRICT;
    }

    public function maxIdleMinutes(): int
    {
        return match ($this) {
            self::STRICT => 30,
            self::BALANCED => 120,
            self::MONITOR => 720,
        };
    }
}
