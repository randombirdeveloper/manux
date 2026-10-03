<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Middlewares\TelemetryMiddleware;
use App\Monitoring\Export\PrometheusExporter;
use App\Monitoring\SloChecker;
use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;
use PHPUnit\Framework\TestCase;

final class MonitoringArchitectureTest extends TestCase
{
    public function testMonitoringArchitectureComponentsExist(): void
    {
        self::assertTrue(class_exists(RequestTelemetry::class));
        self::assertTrue(class_exists(DatabaseTelemetry::class));
        self::assertTrue(class_exists(CacheTelemetry::class));
        self::assertTrue(class_exists(QueueTelemetry::class));
        self::assertTrue(class_exists(SloChecker::class));
        self::assertTrue(class_exists(PrometheusExporter::class));
        self::assertTrue(class_exists(TelemetryMiddleware::class));
    }

    public function testPrometheusExporterOutputsValidMetrics(): void
    {
        $exporter = new PrometheusExporter();
        $output = $exporter->export();

        self::assertStringContainsString('http_requests_total', $output);
        self::assertStringContainsString('http_request_duration_p95_ms', $output);
        self::assertStringContainsString('db_queries_total', $output);
        self::assertStringContainsString('cache_hit_ratio_percent', $output);
    }
}
