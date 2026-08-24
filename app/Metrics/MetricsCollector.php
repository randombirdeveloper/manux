<?php

declare(strict_types=1);

namespace App\Metrics;

use App\Http\Psr7Response;

class MetricsCollector
{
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

    public static function incrementCounter(string $name, int $amount = 1): void
    {
        if (isset(self::$counters[$name])) {
            self::$counters[$name] += $amount;
        } else {
            self::$counters[$name] = $amount;
        }
    }

    public static function setGauge(string $name, float|int $value): void
    {
        self::$gauges[$name] = $value;
    }

    public function renderPrometheusText(): string
    {
        self::$gauges['memory_usage_bytes'] = memory_get_usage(true);

        $output = "# HELP http_requests_total Total number of HTTP requests\n";
        $output .= "# TYPE http_requests_total counter\n";

        foreach (self::$counters as $key => $val) {
            $output .= "{$key} {$val}\n";
        }

        foreach (self::$gauges as $key => $val) {
            $output .= "{$key} {$val}\n";
        }

        return $output;
    }

    public function toResponse(): Psr7Response
    {
        return new Psr7Response(200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8'], $this->renderPrometheusText());
    }
}

