<?php

declare(strict_types=1);

namespace App\Metrics;

use App\Http\Psr7Response;
use App\Monitoring\Telemetry\InMemoryTelemetryStore;
use App\Monitoring\Telemetry\TelemetryStoreInterface;

class MetricsCollector
{
    private static ?TelemetryStoreInterface $store = null;
    private static mixed $redis = null;
    private static array $counters = [
        'http_requests_total' => 0,
        'http_requests_errors_total' => 0,
        'queue_jobs_processed_total' => 0,
        'queue_jobs_failed_total' => 0,
    ];

    private static array $gauges = [
        'active_database_connections' => 1,
        'queue_lag_seconds' => 0,
        'memory_usage_bytes' => 0,
    ];

    private static array $histograms = [];

    public static function getStore(): TelemetryStoreInterface
    {
        if (self::$store === null) {
            self::$store = new InMemoryTelemetryStore();
        }
        return self::$store;
    }

    public static function setStore(?TelemetryStoreInterface $store): void
    {
        self::$store = $store;
    }

    public static function setRedis(mixed $redis): void
    {
        self::$redis = $redis;
    }

    public static function getRedis(): mixed
    {
        return self::$redis;
    }

    public static function incrementCounter(string $name, int $amount = 1, array $labels = []): void
    {
        $key = self::formatMetricKey($name, $labels);
        self::$counters[$key] = (self::$counters[$key] ?? 0) + $amount;
        self::getStore()->increment($name, $amount, $labels);
        if (self::$redis !== null && is_object(self::$redis) && method_exists(self::$redis, 'hIncrBy')) {
            try {
                self::$redis->hIncrBy('metrics:counters', $key, $amount);
            } catch (\Throwable $e) {
                error_log('[MetricsCollector] ' . $e->getMessage());
            }
        }
    }

    public static function setGauge(string $name, float|int $value, array $labels = []): void
    {
        $key = self::formatMetricKey($name, $labels);
        self::$gauges[$key] = $value;
        self::getStore()->gauge($name, $value, $labels);
        if (self::$redis !== null && is_object(self::$redis) && method_exists(self::$redis, 'hSet')) {
            try {
                self::$redis->hSet('metrics:gauges', $key, (string)$value);
            } catch (\Throwable $e) {
                error_log('[MetricsCollector] ' . $e->getMessage());
            }
        }
    }

    public static function observe(string $name, float $value, array $labels = []): void
    {
        $key = self::formatMetricKey($name, $labels);
        if (!isset(self::$histograms[$key])) {
            self::$histograms[$key] = [];
        }
        if (count(self::$histograms[$key]) >= 10000) {
            array_shift(self::$histograms[$key]);
        }
        self::$histograms[$key][] = $value;
        self::getStore()->observe($name, $value, $labels);
    }

    public static function timer(string $name, callable $callback, array $labels = []): mixed
    {
        $start = microtime(true);
        try {
            return $callback();
        } finally {
            $durationMs = (microtime(true) - $start) * 1000.0;
            self::observe($name, round($durationMs, 4), $labels);
        }
    }

    public static function calculateRequestRate(): float
    {
        $currentCount = self::getCounter('http_requests_total');
        $rate = (float)$currentCount;
        self::setGauge('requests_per_second', round($rate, 2));
        return round($rate, 2);
    }

    public static function getCounter(string $name, array $labels = []): int
    {
        $key = self::formatMetricKey($name, $labels);
        $storeCounters = self::getStore()->getCounters();
        if (isset($storeCounters[$key])) {
            return (int)$storeCounters[$key];
        }
        return self::$counters[$key] ?? 0;
    }

    public static function getGauge(string $name, array $labels = []): float|int
    {
        $key = self::formatMetricKey($name, $labels);
        $storeGauges = self::getStore()->getGauges();
        if (isset($storeGauges[$key])) {
            return $storeGauges[$key];
        }
        return self::$gauges[$key] ?? 0;
    }

    public static function getHistogram(string $name, array $labels = []): array
    {
        $key = self::formatMetricKey($name, $labels);
        $storeHistograms = self::getStore()->getHistograms();
        if (isset($storeHistograms[$key])) {
            return $storeHistograms[$key];
        }
        return self::$histograms[$key] ?? [];
    }

    public static function reset(): void
    {
        self::$counters = [
            'http_requests_total' => 0,
            'http_requests_errors_total' => 0,
            'queue_jobs_processed_total' => 0,
            'queue_jobs_failed_total' => 0,
        ];
        self::$gauges = [
            'active_database_connections' => 1,
            'queue_lag_seconds' => 0,
            'memory_usage_bytes' => 0,
        ];
        self::$histograms = [];
        self::$store = null;
        self::$redis = null;
    }

    public function renderPrometheusText(): string
    {
        self::$gauges['memory_usage_bytes'] = memory_get_usage(true);

        $descriptions = [
            'http_requests_total' => 'Total number of HTTP requests',
            'http_requests_errors_total' => 'Total number of HTTP request errors',
            'queue_jobs_processed_total' => 'Total number of processed queue jobs',
            'queue_jobs_failed_total' => 'Total number of failed queue jobs',
            'active_database_connections' => 'Current number of active database connections',
            'queue_lag_seconds' => 'Current queue lag in seconds',
            'memory_usage_bytes' => 'Current memory usage in bytes',
        ];

        $output = '';
        $declared = [];

        $allCounters = array_merge(self::$counters, self::getStore()->getCounters());
        foreach ($allCounters as $key => $val) {
            $baseName = (string)preg_replace('/\{.*\}$/', '', (string)$key);
            if (!isset($declared[$baseName])) {
                $desc = $descriptions[$baseName] ?? "Total count of {$baseName}";
                $output .= "# HELP {$baseName} {$desc}\n";
                $output .= "# TYPE {$baseName} counter\n";
                $declared[$baseName] = true;
            }
            $output .= "{$key} {$val}\n";
        }

        $allGauges = array_merge(self::$gauges, self::getStore()->getGauges());
        foreach ($allGauges as $key => $val) {
            $baseName = (string)preg_replace('/\{.*\}$/', '', (string)$key);
            if (!isset($declared[$baseName])) {
                $desc = $descriptions[$baseName] ?? "Current value of {$baseName}";
                $output .= "# HELP {$baseName} {$desc}\n";
                $output .= "# TYPE {$baseName} gauge\n";
                $declared[$baseName] = true;
            }
            $output .= "{$key} {$val}\n";
        }

        $defaultBuckets = [5.0, 10.0, 25.0, 50.0, 100.0, 250.0, 500.0, 1000.0, 2500.0, 5000.0, 10000.0];
        $allHistograms = array_merge(self::$histograms, self::getStore()->getHistograms());
        foreach ($allHistograms as $key => $values) {
            if (empty($values) || !is_array($values)) {
                continue;
            }
            $numericValues = array_map(fn ($v) => (float)$v, $values);
            $count = count($numericValues);
            $sum = array_sum($numericValues);
            sort($numericValues);
            $p50 = $numericValues[(int)floor(($count - 1) * 0.5)];
            $p90 = $numericValues[(int)floor(($count - 1) * 0.9)];
            $p99 = $numericValues[(int)floor(($count - 1) * 0.99)];

            $cleanKey = (string)preg_replace('/\{.*\}$/', '', (string)$key);
            if (!isset($declared[$cleanKey])) {
                $output .= "# HELP {$cleanKey} Histogram of {$cleanKey}\n";
                $output .= "# TYPE {$cleanKey} histogram\n";
                $declared[$cleanKey] = true;
            }

            foreach ($defaultBuckets as $bucket) {
                $bucketCount = 0;
                foreach ($numericValues as $v) {
                    if ($v <= $bucket) {
                        $bucketCount++;
                    }
                }
                $output .= "{$cleanKey}_bucket{le=\"{$bucket}\"} {$bucketCount}\n";
            }
            $output .= "{$cleanKey}_bucket{le=\"+Inf\"} {$count}\n";
            $output .= "{$cleanKey}_count {$count}\n";
            $output .= "{$cleanKey}_sum {$sum}\n";
            $output .= "{$cleanKey}{quantile=\"0.5\"} {$p50}\n";
            $output .= "{$cleanKey}{quantile=\"0.9\"} {$p90}\n";
            $output .= "{$cleanKey}{quantile=\"0.99\"} {$p99}\n";
        }

        return $output;
    }

    public function toResponse(): Psr7Response
    {
        return new Psr7Response(200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8'], $this->renderPrometheusText());
    }

    private static function formatMetricKey(string $name, array $labels = []): string
    {
        if (empty($labels)) {
            return $name;
        }

        $formatted = [];
        foreach ($labels as $k => $v) {
            $safeVal = str_replace(['\\', '"'], ['\\\\', '\"'], (string)$v);
            $formatted[] = "{$k}=\"{$safeVal}\"";
        }

        return $name . '{' . implode(',', $formatted) . '}';
    }
}
