<?php

declare(strict_types=1);

namespace Tests\Integration\Monitoring;

use App\Database\Connection;
use App\Database\MigrationRunner;
use App\I18n\Translator;
use App\Logging\Logger;
use App\Monitoring\AlertEvaluator;
use App\Monitoring\Telemetry\CacheTelemetry;
use App\Monitoring\Telemetry\DatabaseTelemetry;
use App\Monitoring\Telemetry\QueueTelemetry;
use App\Monitoring\Telemetry\RequestTelemetry;
use PHPUnit\Framework\TestCase;

final class AlertEvaluatorIntegrationTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        RequestTelemetry::clear();
        DatabaseTelemetry::reset();
        CacheTelemetry::reset();
        QueueTelemetry::reset();

        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    protected function tearDown(): void
    {
        RequestTelemetry::clear();
        DatabaseTelemetry::reset();
        CacheTelemetry::reset();
        QueueTelemetry::reset();
    }

    public function testEvaluatorHealthyUnderNormalLoad(): void
    {
        for ($i = 0; $i < 20; $i++) {
            RequestTelemetry::record('forum.threads.index', 'GET', 200, 30.0, 'tenant_1');
        }

        $evaluator = new AlertEvaluator(new Translator(), new Logger(), $this->connection, 5.0, 500.0, 300.0, 60.0);
        $result = $evaluator->evaluate('tenant_1');

        self::assertSame('healthy', $result['status']);
        self::assertEmpty($result['alerts']);
        self::assertSame(20, $result['metrics']['total_requests']);
        self::assertSame(0.0, $result['metrics']['error_rate_percent']);
    }

    public function testEvaluatorTriggersSpikeAlerts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            RequestTelemetry::record('api.v1.threads', 'GET', 500, 450.0, 'default');
        }

        $evaluator = new AlertEvaluator(new Translator(), new Logger(), $this->connection, 5.0, 500.0, 300.0, 60.0);
        $result = $evaluator->evaluate('default');

        self::assertSame('critical', $result['status']);
        self::assertNotEmpty($result['alerts']);
        self::assertSame(10, $result['metrics']['total_requests']);
        self::assertSame(100.0, $result['metrics']['error_rate_percent']);
    }
}
