<?php

declare(strict_types=1);

return [
    'alert_error_rate_high' => 'HTTP-Fehlerratenschwellenwert überschritten: :rate% (Schwelle: :threshold%)',
    'alert_web_latency_high' => 'Web-P95-Antwortzeitschwellenwert überschritten: :p95 ms (Schwelle: :threshold ms)',
    'alert_api_latency_high' => 'API-P95-Antwortzeitschwellenwert überschritten: :p95 ms (Schwelle: :threshold ms)',
    'alert_queue_lag_high' => 'Warteschlangenverzögerungsschwellenwert überschritten: :lag s (Schwelle: :threshold s)',
    'alert_outbox_dead_letters' => ':count unzustellbare Dead-Letter-Nachrichten in der Outbox erkannt',
    'alerts_detected' => ':count aktive Überwachungswarnungen erkannt',
    'telemetry_event' => 'Telemetrieereignis aufgezeichnet',
];
