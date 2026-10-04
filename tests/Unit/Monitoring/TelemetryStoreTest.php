<?php

declare(strict_types=1);

namespace Tests\Unit\Monitoring;

use App\Metrics\MetricsCollector;
use App\Monitoring\Telemetry\InMemoryTelemetryStore;
use Manux\Extension\RedisInfrastructure\RedisTelemetryStore;
use PHPUnit\Framework\TestCase;

final class TelemetryStoreTest extends TestCase
{
    protected function setUp(): void
    {
        MetricsCollector::reset();
    }

    protected function tearDown(): void
    {
        MetricsCollector::reset();
    }

    public function testInMemoryTelemetryStoreCountersAndGauges(): void
    {
        $store = new InMemoryTelemetryStore();

        $store->increment('test_counter', 1, ['tenant' => 'alpha']);
        $store->increment('test_counter', 4, ['tenant' => 'alpha']);
        $store->increment('test_counter', 2, ['tenant' => 'beta']);

        $counters = $store->getCounters();
        self::assertSame(5, $counters['test_counter{tenant="alpha"}']);
        self::assertSame(2, $counters['test_counter{tenant="beta"}']);

        $store->gauge('queue_lag', 45.5, ['queue' => 'emails']);
        $gauges = $store->getGauges();
        self::assertSame(45.5, $gauges['queue_lag{queue="emails"}']);

        $store->observe('http_duration', 120.0, ['route' => 'home']);
        $store->observe('http_duration', 80.0, ['route' => 'home']);
        $histograms = $store->getHistograms();
        self::assertCount(2, $histograms['http_duration{route="home"}']);

        $store->reset();
        self::assertEmpty($store->getCounters());
        self::assertEmpty($store->getGauges());
        self::assertEmpty($store->getHistograms());
    }

    public function testRedisTelemetryStoreFallbackWithoutRedis(): void
    {
        $store = new RedisTelemetryStore(null);

        $store->increment('http_requests', 3, ['method' => 'POST']);
        $store->gauge('cpu_usage', 72.0);
        $store->observe('response_time', 25.0);

        $counters = $store->getCounters();
        $gauges = $store->getGauges();
        $histograms = $store->getHistograms();

        self::assertSame(3, $counters['http_requests{method="POST"}']);
        self::assertSame(72.0, $gauges['cpu_usage']);
        self::assertCount(1, $histograms['response_time']);
    }

    public function testMetricsCollectorIntegratesWithStore(): void
    {
        $store = new InMemoryTelemetryStore();
        MetricsCollector::setStore($store);

        MetricsCollector::incrementCounter('custom_hits', 10, ['region' => 'eu']);
        MetricsCollector::setGauge('memory_pressure', 88.5);

        self::assertSame(10, MetricsCollector::getCounter('custom_hits', ['region' => 'eu']));
        self::assertSame(88.5, MetricsCollector::getGauge('memory_pressure'));

        $rendered = (new MetricsCollector())->renderPrometheusText();
        self::assertStringContainsString('custom_hits{region="eu"} 10', $rendered);
        self::assertStringContainsString('memory_pressure 88.5', $rendered);
    }
}
