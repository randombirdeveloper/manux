<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

final class QueueTelemetry
{
    private static int $processed = 0;
    private static int $failed = 0;
    private static float $oldestJobAgeSeconds = 0.0;
    private static int $pendingJobs = 0;

    public static function recordProcessed(string $jobClass = '', float $durationMs = 0.0): void
    {
        self::$processed++;
    }

    public static function recordFailed(string $jobClass = '', string $error = ''): void
    {
        self::$failed++;
    }

    public static function setQueueLag(float $seconds): void
    {
        self::$oldestJobAgeSeconds = $seconds;
    }

    public static function setPendingJobs(int $count): void
    {
        self::$pendingJobs = $count;
    }

    public static function getProcessed(): int
    {
        return self::$processed;
    }

    public static function getFailed(): int
    {
        return self::$failed;
    }

    public static function getOldestJobAgeSeconds(): float
    {
        return self::$oldestJobAgeSeconds;
    }

    public static function getQueueLag(): float
    {
        return self::$oldestJobAgeSeconds;
    }

    public static function getPendingJobs(): int
    {
        return self::$pendingJobs;
    }

    public static function reset(): void
    {
        self::$processed = 0;
        self::$failed = 0;
        self::$oldestJobAgeSeconds = 0.0;
        self::$pendingJobs = 0;
    }
}
