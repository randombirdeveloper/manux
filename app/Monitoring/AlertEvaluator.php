<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Database\Connection;
use App\I18n\Translator;
use App\Logging\Logger;
use App\Metrics\MetricsCollector;
use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;
use Throwable;

final class AlertEvaluator
{
    private Translator $translator;
    private Logger $logger;
    private ?Connection $connection;
    private float $maxErrorRate;
    private float $maxWebP95Ms;
    private float $maxApiP95Ms;
    private float $maxQueueLagSeconds;

    public function __construct(
        ?Translator $translator = null,
        ?Logger $logger = null,
        ?Connection $connection = null,
        float $maxErrorRate = 5.0,
        float $maxWebP95Ms = 500.0,
        float $maxApiP95Ms = 300.0,
        float $maxQueueLagSeconds = 60.0
    ) {
        $this->translator = $translator ?? new Translator();
        $this->logger = $logger ?? new Logger();
        $this->connection = $connection;
        $this->maxErrorRate = $maxErrorRate;
        $this->maxWebP95Ms = $maxWebP95Ms;
        $this->maxApiP95Ms = $maxApiP95Ms;
        $this->maxQueueLagSeconds = $maxQueueLagSeconds;
    }

    public function evaluate(?string $tenantId = null): array
    {
        $alerts = [];
        $samples = RequestTelemetry::getSamples();
        $totalRequests = count($samples);

        $errorCount = 0;
        foreach ($samples as $sample) {
            if ($tenantId !== null && ($sample['tenant'] ?? 'default') !== $tenantId) {
                continue;
            }
            if ((int)($sample['status'] ?? 200) >= 500) {
                $errorCount++;
            }
        }

        $errorRate = $totalRequests > 0 ? round(($errorCount / $totalRequests) * 100.0, 2) : 0.0;
        if ($errorRate > $this->maxErrorRate) {
            $alerts[] = [
                'rule' => 'http_error_rate_spike',
                'severity' => 'critical',
                'current_value' => $errorRate,
                'threshold' => $this->maxErrorRate,
                'message' => $this->translator->trans('monitoring.alert_error_rate_high', [
                    'rate' => (string)$errorRate,
                    'threshold' => (string)$this->maxErrorRate,
                ]),
            ];
        }

        $webP95 = RequestTelemetry::calculatePercentile(0.95, 'web');
        if ($webP95 > $this->maxWebP95Ms) {
            $alerts[] = [
                'rule' => 'http_web_latency_p95',
                'severity' => 'warning',
                'current_value' => $webP95,
                'threshold' => $this->maxWebP95Ms,
                'message' => $this->translator->trans('monitoring.alert_web_latency_high', [
                    'p95' => (string)$webP95,
                    'threshold' => (string)$this->maxWebP95Ms,
                ]),
            ];
        }

        $apiP95 = RequestTelemetry::calculatePercentile(0.95, 'api');
        if ($apiP95 > $this->maxApiP95Ms) {
            $alerts[] = [
                'rule' => 'http_api_latency_p95',
                'severity' => 'warning',
                'current_value' => $apiP95,
                'threshold' => $this->maxApiP95Ms,
                'message' => $this->translator->trans('monitoring.alert_api_latency_high', [
                    'p95' => (string)$apiP95,
                    'threshold' => (string)$this->maxApiP95Ms,
                ]),
            ];
        }

        $queueLag = QueueTelemetry::getQueueLag();
        if ($queueLag > $this->maxQueueLagSeconds) {
            $alerts[] = [
                'rule' => 'queue_lag_high',
                'severity' => 'critical',
                'current_value' => $queueLag,
                'threshold' => $this->maxQueueLagSeconds,
                'message' => $this->translator->trans('monitoring.alert_queue_lag_high', [
                    'lag' => (string)$queueLag,
                    'threshold' => (string)$this->maxQueueLagSeconds,
                ]),
            ];
        }

        $deadLetterCount = $this->checkDeadLetterCount($tenantId);
        if ($deadLetterCount > 0) {
            $alerts[] = [
                'rule' => 'outbox_dead_letter_spike',
                'severity' => 'critical',
                'current_value' => $deadLetterCount,
                'threshold' => 0,
                'message' => $this->translator->trans('monitoring.alert_outbox_dead_letters', [
                    'count' => (string)$deadLetterCount,
                ]),
            ];
        }

        $status = 'healthy';
        foreach ($alerts as $alert) {
            if ($alert['severity'] === 'critical') {
                $status = 'critical';
                break;
            }
            $status = 'warning';
        }

        if (!empty($alerts)) {
            $this->logger->warning($this->translator->trans('monitoring.alerts_detected', ['count' => (string)count($alerts)]), [
                'status' => $status,
                'alerts' => $alerts,
                'tenant' => $tenantId ?? 'all',
            ]);
        }

        return [
            'status' => $status,
            'alerts' => $alerts,
            'metrics' => [
                'total_requests' => $totalRequests,
                'error_rate_percent' => $errorRate,
                'web_p95_ms' => $webP95,
                'api_p95_ms' => $apiP95,
                'queue_lag_seconds' => $queueLag,
                'outbox_dead_letters' => $deadLetterCount,
                'db_total_queries' => DatabaseTelemetry::getTotalQueries(),
                'db_slow_queries' => DatabaseTelemetry::getSlowQueries(),
                'cache_hit_ratio' => CacheTelemetry::getHitRatio(),
                'memory_peak_bytes' => memory_get_peak_usage(true),
            ],
        ];
    }

    private function checkDeadLetterCount(?string $tenantId = null): int
    {
        if ($this->connection === null) {
            return 0;
        }

        try {
            $qb = (new \App\Database\Query\QueryBuilder($this->connection))
                ->table('outbox_messages')
                ->where('status', '=', 4);

            if ($tenantId !== null) {
                $qb->where('tenant_id', '=', $tenantId);
            }

            return $qb->count();
        } catch (Throwable) {
            return 0;
        }
    }
}
