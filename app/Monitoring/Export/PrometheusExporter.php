<?php

declare(strict_types=1);

namespace App\Monitoring\Export;

use App\Monitoring\SloChecker;
use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;

final class PrometheusExporter
{
    public function export(): string
    {
        $slo = (new SloChecker())->evaluate();
        $metrics = $slo['metrics'];

        $lines = [];

        $lines[] = '# HELP http_requests_total Total number of HTTP requests processed';
        $lines[] = '# TYPE http_requests_total counter';
        $lines[] = 'http_requests_total ' . count(RequestTelemetry::getSamples());

        $lines[] = '# HELP http_request_duration_p95_ms 95th percentile HTTP request duration in milliseconds';
        $lines[] = '# TYPE http_request_duration_p95_ms gauge';
        $lines[] = 'http_request_duration_p95_ms{scope="web"} ' . $metrics['web_p95_ms'];
        $lines[] = 'http_request_duration_p95_ms{scope="api"} ' . $metrics['api_p95_ms'];

        $lines[] = '# HELP http_error_rate_percent Percentage of HTTP 5xx errors';
        $lines[] = '# TYPE http_error_rate_percent gauge';
        $lines[] = 'http_error_rate_percent ' . $metrics['error_rate_percent'];

        $lines[] = '# HELP db_queries_total Total database queries executed';
        $lines[] = '# TYPE db_queries_total counter';
        $lines[] = 'db_queries_total ' . $metrics['db_total_queries'];

        $lines[] = '# HELP db_slow_queries_total Total database queries exceeding threshold';
        $lines[] = '# TYPE db_slow_queries_total counter';
        $lines[] = 'db_slow_queries_total ' . $metrics['db_slow_queries'];

        $lines[] = '# HELP cache_hit_ratio_percent Cache hit percentage';
        $lines[] = '# TYPE cache_hit_ratio_percent gauge';
        $lines[] = 'cache_hit_ratio_percent ' . $metrics['cache_hit_ratio'];

        $lines[] = '# HELP queue_lag_seconds Age of oldest pending job in seconds';
        $lines[] = '# TYPE queue_lag_seconds gauge';
        $lines[] = 'queue_lag_seconds ' . $metrics['queue_lag_seconds'];

        $lines[] = '# HELP queue_jobs_processed_total Total queue jobs processed';
        $lines[] = '# TYPE queue_jobs_processed_total counter';
        $lines[] = 'queue_jobs_processed_total ' . QueueTelemetry::getProcessed();

        $lines[] = '# HELP queue_jobs_failed_total Total queue jobs failed';
        $lines[] = '# TYPE queue_jobs_failed_total counter';
        $lines[] = 'queue_jobs_failed_total ' . QueueTelemetry::getFailed();

        $lines[] = '# HELP memory_peak_bytes Process peak memory usage in bytes';
        $lines[] = '# TYPE memory_peak_bytes gauge';
        $lines[] = 'memory_peak_bytes ' . memory_get_peak_usage(true);

        return implode("\n", $lines) . "\n";
    }
}
