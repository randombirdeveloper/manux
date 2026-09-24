<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Domain;

enum OptimizationLevel: string
{
    case Off = 'off';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Auto = 'auto';

    public function shouldBlockImages(): bool
    {
        return $this === self::Medium || $this === self::High;
    }

    public function shouldBlockAvatars(): bool
    {
        return $this === self::High;
    }

    public function shouldDisableEffects(): bool
    {
        return $this === self::High;
    }

    public function maxConcurrentDownloads(): int
    {
        return 3;
    }

    public function isAuto(): bool
    {
        return $this === self::Auto;
    }
}
