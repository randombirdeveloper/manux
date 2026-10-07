<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Metrics\MetricsCollector;
use PHPUnit\Framework\TestCase;

final class MetricsCollectorRedisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        MetricsCollector::reset();
    }

    protected function tearDown(): void
    {
        MetricsCollector::reset();
        parent::tearDown();
    }

    public function testDefaultCountersAndGauges(): void
    {
        $collector = new MetricsCollector();
        $output = $collector->renderPrometheusText();

        $this->assertStringContainsString('http_requests_total 0', $output);
        $this->assertStringContainsString('active_database_connections 1', $output);
        $this->assertSame(0, MetricsCollector::getCounter('http_requests_total'));
        $this->assertSame(1, MetricsCollector::getGauge('active_database_connections'));
    }

    public function testIncrementCounterWithAndWithoutLabels(): void
    {
        MetricsCollector::incrementCounter('http_requests_total', 3);
        $this->assertSame(3, MetricsCollector::getCounter('http_requests_total'));

        MetricsCollector::incrementCounter('http_requests_total', 2, ['method' => 'GET', 'status' => '200']);
        $this->assertSame(2, MetricsCollector::getCounter('http_requests_total', ['method' => 'GET', 'status' => '200']));

        $output = (new MetricsCollector())->renderPrometheusText();
        $this->assertStringContainsString('http_requests_total 3', $output);
        $this->assertStringContainsString('http_requests_total{method="GET",status="200"} 2', $output);
    }

    public function testSetGaugeWithLabels(): void
    {
        MetricsCollector::setGauge('queue_lag_seconds', 4.5);
        $this->assertSame(4.5, MetricsCollector::getGauge('queue_lag_seconds'));

        MetricsCollector::setGauge('memory_pool_bytes', 1048576, ['pool' => 'db']);
        $this->assertSame(1048576, MetricsCollector::getGauge('memory_pool_bytes', ['pool' => 'db']));

        $output = (new MetricsCollector())->renderPrometheusText();
        $this->assertStringContainsString('queue_lag_seconds 4.5', $output);
        $this->assertStringContainsString('memory_pool_bytes{pool="db"} 1048576', $output);
    }

    public function testHistogramQuantilesAndSummary(): void
    {
        MetricsCollector::observe('response_duration_ms', 10.0);
        MetricsCollector::observe('response_duration_ms', 20.0);
        MetricsCollector::observe('response_duration_ms', 30.0);
        MetricsCollector::observe('response_duration_ms', 40.0);
        MetricsCollector::observe('response_duration_ms', 50.0);

        $history = MetricsCollector::getHistogram('response_duration_ms');
        $this->assertCount(5, $history);

        $output = (new MetricsCollector())->renderPrometheusText();
        $this->assertStringContainsString('response_duration_ms_count 5', $output);
        $this->assertStringContainsString('response_duration_ms_sum 150', $output);
        $this->assertStringContainsString('response_duration_ms{quantile="0.5"} 30', $output);
        $this->assertStringContainsString('response_duration_ms{quantile="0.9"} 40', $output);
    }

    public function testTimerHelperMeasuresDuration(): void
    {
        $result = MetricsCollector::timer('db_query_ms', function () {
            usleep(2000);
            return 'query_success';
        }, ['table' => 'users']);

        $this->assertSame('query_success', $result);
        $observations = MetricsCollector::getHistogram('db_query_ms', ['table' => 'users']);
        $this->assertCount(1, $observations);
        $this->assertGreaterThan(1.0, $observations[0]);
    }

    public function testRedisIntegration(): void
    {
        $redisMock = new class () {
            public array $hIncrCalls = [];
            public array $hSetCalls = [];

            public function hIncrBy(string $key, string $field, int $value): int
            {
                $this->hIncrCalls[] = [$key, $field, $value];
                return $value;
            }

            public function hSet(string $key, string $field, string $value): int
            {
                $this->hSetCalls[] = [$key, $field, $value];
                return 1;
            }
        };

        MetricsCollector::setRedis($redisMock);
        $this->assertSame($redisMock, MetricsCollector::getRedis());

        MetricsCollector::incrementCounter('api_hits', 5, ['endpoint' => '/api/test']);
        $this->assertCount(1, $redisMock->hIncrCalls);
        $this->assertSame('metrics:counters', $redisMock->hIncrCalls[0][0]);
        $this->assertSame('api_hits{endpoint="/api/test"}', $redisMock->hIncrCalls[0][1]);
        $this->assertSame(5, $redisMock->hIncrCalls[0][2]);

        MetricsCollector::setGauge('active_workers', 8);
        $this->assertCount(1, $redisMock->hSetCalls);
        $this->assertSame('metrics:gauges', $redisMock->hSetCalls[0][0]);
        $this->assertSame('active_workers', $redisMock->hSetCalls[0][1]);
        $this->assertSame('8', $redisMock->hSetCalls[0][2]);
    }

    public function testToResponseReturnsPrometheusContentType(): void
    {
        $collector = new MetricsCollector();
        $response = $collector->toResponse();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('text/plain', $response->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('http_requests_total', (string)$response->getBody());
    }
}
