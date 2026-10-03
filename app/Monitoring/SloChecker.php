<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;

final class SloChecker
{
    private float $maxWebP95LatencyMs;
    private float $maxApiP95LatencyMs;
    private float $maxErrorRatePercent;
    private float $maxQueueLagSeconds;

    public function __construct(
        float $maxWebP95LatencyMs = 500.0,
        float $maxApiP95LatencyMs = 300.0,
        float $maxErrorRatePercent = 0.1,
        float $maxQueueLagSeconds = 60.0
    ) {
        $this->maxWebP95LatencyMs = $maxWebP95LatencyMs;
        $this->maxApiP95LatencyMs = $maxApiP95LatencyMs;
        $this->maxErrorRatePercent = $maxErrorRatePercent;
        $this->maxQueueLagSeconds = $maxQueueLagSeconds;
    }

    public function evaluate(): array
    {
        $webP95 = RequestTelemetry::calculatePercentile(95.0, 'web');
        $apiP95 = RequestTelemetry::calculatePercentile(95.0, 'api');
        $errorRate = RequestTelemetry::getErrorRate();
        $queueLag = QueueTelemetry::getOldestJobAgeSeconds();

        $violations = [];

        if ($webP95 > $this->maxWebP95LatencyMs && $webP95 > 0.0) {
            $violations[] = "Web p95 latency ({$webP95}ms) exceeded SLO budget ({$this->maxWebP95LatencyMs}ms)";
        }

        if ($apiP95 > $this->maxApiP95LatencyMs && $apiP95 > 0.0) {
            $violations[] = "API p95 latency ({$apiP95}ms) exceeded SLO budget ({$this->maxApiP95LatencyMs}ms)";
        }

        if ($errorRate > $this->maxErrorRatePercent && $errorRate > 0.0) {
            $violations[] = "Error rate ({$errorRate}%) exceeded SLO budget ({$this->maxErrorRatePercent}%)";
        }

        if ($queueLag > $this->maxQueueLagSeconds) {
            $violations[] = "Queue lag ({$queueLag}s) exceeded SLO budget ({$this->maxQueueLagSeconds}s)";
        }

        return [
            'compliant' => empty($violations),
            'violations' => $violations,
            'metrics' => [
                'web_p95_ms' => round($webP95, 2),
                'api_p95_ms' => round($apiP95, 2),
                'error_rate_percent' => round($errorRate, 3),
                'availability_percent' => round(100.0 - $errorRate, 3),
                'queue_lag_seconds' => round($queueLag, 2),
                'cache_hit_ratio' => round(CacheTelemetry::getHitRatio(), 2),
                'db_total_queries' => DatabaseTelemetry::getQueryCount(),
                'db_slow_queries' => DatabaseTelemetry::getSlowQueryCount(),
            ],
            'targets' => [
                'web_p95_budget_ms' => $this->maxWebP95LatencyMs,
                'api_p95_budget_ms' => $this->maxApiP95LatencyMs,
                'error_rate_budget_percent' => $this->maxErrorRatePercent,
                'queue_lag_budget_seconds' => $this->maxQueueLagSeconds,
            ],
        ];
    }
}
