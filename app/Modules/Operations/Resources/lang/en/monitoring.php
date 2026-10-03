<?php

declare(strict_types=1);

return [
    'alert_error_rate_high' => 'HTTP error rate threshold exceeded: :rate% (Threshold: :threshold%)',
    'alert_web_latency_high' => 'Web P95 response time threshold exceeded: :p95 ms (Threshold: :threshold ms)',
    'alert_api_latency_high' => 'API P95 response time threshold exceeded: :p95 ms (Threshold: :threshold ms)',
    'alert_queue_lag_high' => 'Queue lag threshold exceeded: :lag s (Threshold: :threshold s)',
    'alert_outbox_dead_letters' => 'Detected :count dead-letter messages in outbox queue',
    'alerts_detected' => 'Detected :count active monitoring alerts',
    'telemetry_event' => 'Telemetry event recorded',
];
