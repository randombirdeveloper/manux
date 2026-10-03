<?php

declare(strict_types=1);

namespace Tests\Unit\Monitoring;

use App\Monitoring\SloChecker;
use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;
use PHPUnit\Framework\TestCase;

final class SloCheckerTest extends TestCase
{
    protected function setUp(): void
    {
        RequestTelemetry::clear();
        DatabaseTelemetry::reset();
        CacheTelemetry::reset();
        QueueTelemetry::reset();
    }

    protected function tearDown(): void
    {
        RequestTelemetry::clear();
        DatabaseTelemetry::reset();
        CacheTelemetry::reset();
        QueueTelemetry::reset();
    }

    public function testSloEvaluationCompliantUnderNormalConditions(): void
    {
        RequestTelemetry::record('forum.index', 'GET', 200, 45.0, 'default', 'req-1');
        RequestTelemetry::record('threads.show', 'GET', 200, 60.0, 'default', 'req-2');
        RequestTelemetry::record('api.v1.threads', 'GET', 200, 35.0, 'default', 'req-3');

        DatabaseTelemetry::recordQuery('SELECT * FROM threads', 5.0);
        CacheTelemetry::recordHit('thread_1');
        QueueTelemetry::recordProcessed('SendEmailJob', 10.0);
        QueueTelemetry::setQueueLag(5.0);

        $checker = new SloChecker(500.0, 300.0, 0.1, 60.0);
        $result = $checker->evaluate();

        self::assertTrue($result['compliant']);
        self::assertEmpty($result['violations']);
        self::assertGreaterThan(0, $result['metrics']['availability_percent']);
        self::assertSame(100.0, $result['metrics']['cache_hit_ratio']);
    }

    public function testSloEvaluationDetectsViolations(): void
    {
        RequestTelemetry::record('api.v1.threads', 'GET', 200, 450.0, 'default', 'req-slow');
        QueueTelemetry::setQueueLag(120.0);

        $checker = new SloChecker(500.0, 300.0, 0.1, 60.0);
        $result = $checker->evaluate();

        self::assertFalse($result['compliant']);
        self::assertCount(2, $result['violations']);
    }

    public function testTelemetryRecordingAndMetrics(): void
    {
        CacheTelemetry::recordHit('k1');
        CacheTelemetry::recordMiss('k2');
        self::assertSame(50.0, CacheTelemetry::getHitRatio());

        DatabaseTelemetry::recordQuery('SELECT 1', 60.0);
        self::assertSame(1, DatabaseTelemetry::getQueryCount());
        self::assertSame(1, DatabaseTelemetry::getSlowQueryCount());

        QueueTelemetry::recordFailed('FailJob', 'Network error');
        self::assertSame(1, QueueTelemetry::getFailed());
    }
}
