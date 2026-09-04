<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Enums;

enum OverviewColumnRatio: string
{
    case FiftyFifty = '50_50';
    case SixtyForty = '60_40';
    case FortySixty = '40_60';

    public function cssGridClasses(): string
    {
        return match ($this) {
            self::FiftyFifty => 'grid grid-cols-1 lg:grid-cols-2 gap-6',
            self::SixtyForty => 'grid grid-cols-1 lg:grid-cols-12 gap-6',
            self::FortySixty => 'grid grid-cols-1 lg:grid-cols-12 gap-6',
        };
    }

    public function leftColumnSpanClass(): string
    {
        return match ($this) {
            self::FiftyFifty => 'w-full',
            self::SixtyForty => 'lg:col-span-7',
            self::FortySixty => 'lg:col-span-5',
        };
    }

    public function rightColumnSpanClass(): string
    {
        return match ($this) {
            self::FiftyFifty => 'w-full',
            self::SixtyForty => 'lg:col-span-5',
            self::FortySixty => 'lg:col-span-7',
        };
    }
}
