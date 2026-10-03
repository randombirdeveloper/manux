<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

final class CacheTelemetry
{
    private static int $hits = 0;
    private static int $misses = 0;
    private static int $writes = 0;

    public static function recordHit(string $key = '', string $tenantId = 'default'): void
    {
        self::$hits++;
    }

    public static function recordMiss(string $key = '', string $tenantId = 'default'): void
    {
        self::$misses++;
    }

    public static function recordWrite(string $key = '', string $tenantId = 'default'): void
    {
        self::$writes++;
    }

    public static function getHits(): int
    {
        return self::$hits;
    }

    public static function getMisses(): int
    {
        return self::$misses;
    }

    public static function getWrites(): int
    {
        return self::$writes;
    }

    public static function getHitRatio(): float
    {
        $total = self::$hits + self::$misses;
        if ($total === 0) {
            return 100.0;
        }

        return (self::$hits / $total) * 100.0;
    }

    public static function reset(): void
    {
        self::$hits = 0;
        self::$misses = 0;
        self::$writes = 0;
    }
}
