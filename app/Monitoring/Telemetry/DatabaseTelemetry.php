<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

final class DatabaseTelemetry
{
    private static int $queryCount = 0;
    private static float $totalDurationMs = 0.0;
    private static int $slowQueryCount = 0;
    private static float $slowQueryThresholdMs = 50.0;
    private static array $queryLog = [];

    public static function recordQuery(string $sql, float $durationMs, string $tenantId = 'default'): void
    {
        self::$queryCount++;
        self::$totalDurationMs += $durationMs;

        if ($durationMs >= self::$slowQueryThresholdMs) {
            self::$slowQueryCount++;
        }

        if (count(self::$queryLog) < 100) {
            self::$queryLog[] = [
                'sql' => $sql,
                'duration' => $durationMs,
                'tenant' => $tenantId,
                'slow' => $durationMs >= self::$slowQueryThresholdMs,
            ];
        }
    }

    public static function getQueryCount(): int
    {
        return self::$queryCount;
    }

    public static function getTotalQueries(): int
    {
        return self::$queryCount;
    }

    public static function getTotalDurationMs(): float
    {
        return self::$totalDurationMs;
    }

    public static function getSlowQueryCount(): int
    {
        return self::$slowQueryCount;
    }

    public static function getSlowQueries(): int
    {
        return self::$slowQueryCount;
    }

    public static function getQueryLog(): array
    {
        return self::$queryLog;
    }

    public static function reset(): void
    {
        self::$queryCount = 0;
        self::$totalDurationMs = 0.0;
        self::$slowQueryCount = 0;
        self::$queryLog = [];
    }
}
