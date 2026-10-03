<?php

declare(strict_types=1);

namespace App\Monitoring\Telemetry;

final class RequestTelemetry
{
    private static array $samples = [];
    private static int $maxSamples = 1000;

    public static function record(
        string $routeName,
        string $method,
        int $statusCode,
        float $durationMs,
        string $tenantId = 'default',
        ?string $requestId = null,
        int $memoryBytes = 0
    ): void {
        if (count(self::$samples) >= self::$maxSamples) {
            array_shift(self::$samples);
        }

        self::$samples[] = [
            'route' => $routeName,
            'method' => strtoupper($method),
            'status' => $statusCode,
            'duration' => $durationMs,
            'tenant' => $tenantId,
            'request_id' => $requestId,
            'memory' => $memoryBytes > 0 ? $memoryBytes : memory_get_peak_usage(true),
            'timestamp' => microtime(true),
        ];
    }

    public static function getSamples(): array
    {
        return self::$samples;
    }

    public static function clear(): void
    {
        self::$samples = [];
    }

    public static function calculatePercentile(float $percentile, ?string $scope = null): float
    {
        $durations = [];
        foreach (self::$samples as $sample) {
            if ($scope === 'api' && !str_starts_with((string)$sample['route'], 'api.')) {
                continue;
            }
            if ($scope === 'web' && str_starts_with((string)$sample['route'], 'api.')) {
                continue;
            }
            $durations[] = (float)$sample['duration'];
        }

        if (empty($durations)) {
            return 0.0;
        }

        sort($durations);
        $count = count($durations);
        $index = (int)ceil(($percentile / 100.0) * $count) - 1;
        $index = max(0, min($index, $count - 1));

        return $durations[$index];
    }

    public static function getErrorRate(): float
    {
        if (empty(self::$samples)) {
            return 0.0;
        }

        $errors = 0;
        foreach (self::$samples as $sample) {
            if ((int)$sample['status'] >= 500) {
                $errors++;
            }
        }

        return ($errors / count(self::$samples)) * 100.0;
    }
}
