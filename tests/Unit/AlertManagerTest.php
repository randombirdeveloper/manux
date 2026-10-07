<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Logging\Logger;
use App\Metrics\MetricsCollector;
use App\Monitoring\AlertManager;
use App\Monitoring\AlertRule;
use PHPUnit\Framework\TestCase;

final class AlertManagerTest extends TestCase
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

    public function testAddAndRetrieveRules(): void
    {
        $manager = new AlertManager();
        $rule = new AlertRule('custom_check', 'warning', fn () => ['triggered' => false, 'message' => 'ok']);

        $manager->addRule($rule);

        $this->assertCount(1, $manager->getRules());
        $this->assertSame($rule, $manager->getRule('custom_check'));
        $this->assertSame('custom_check', $rule->getName());
        $this->assertSame('warning', $rule->getSeverity());
    }

    public function testFiringAndResolutionLifecycle(): void
    {
        $manager = new AlertManager();
        $stateTracker = new class () {
            public bool $triggered = false;
        };
        $dispatched = [];

        $manager->addRule(new AlertRule(
            'database_latency',
            'critical',
            function () use ($stateTracker) {
                return [
                    'triggered' => $stateTracker->triggered,
                    'message' => $stateTracker->triggered ? 'High latency' : 'Latency normal',
                    'value' => $stateTracker->triggered ? 150 : 2,
                    'threshold' => 100,
                ];
            },
            60
        ));

        $manager->addHandler(function (string $name, string $status, string $message, string $severity) use (&$dispatched) {
            $dispatched[] = compact('name', 'status', 'message', 'severity');
        });

        $manager->check();
        $this->assertCount(0, $dispatched);
        $this->assertNull($manager->getState('database_latency'));

        $stateTracker->triggered = true;
        $manager->check();
        $this->assertCount(1, $dispatched);
        $this->assertSame('FIRING', $dispatched[0]['status']);
        $this->assertSame('critical', $dispatched[0]['severity']);
        $firingStates = $manager->getAllStates();
        $this->assertArrayHasKey('database_latency', $firingStates);
        $this->assertSame('FIRING', $firingStates['database_latency']['status']);

        $manager->check();
        $this->assertCount(1, $dispatched);

        $stateTracker->triggered = false;
        $manager->check();
        $this->assertCount(2, $dispatched);
        $this->assertSame('RESOLVED', $dispatched[1]['status']);
        $resolvedStates = $manager->getAllStates();
        $this->assertArrayHasKey('database_latency', $resolvedStates);
        $this->assertSame('OK', $resolvedStates['database_latency']['status']);
    }

    public function testDefaultAlertRulesTriggerOnMetrics(): void
    {
        $capturedLogs = [];
        $logger = new Logger();
        $logger->addHandler(new class ($capturedLogs) implements \App\Logging\handlers\HandlerInterface {
            public function __construct(public array &$logs)
            {
            }
            public function handle(string $level, string $message, array $context = []): void
            {
                $this->logs[] = compact('level', 'message', 'context');
            }
        });

        $manager = AlertManager::createDefault($logger);
        $this->assertCount(3, $manager->getRules());

        MetricsCollector::setGauge('queue_lag_seconds', 120);

        MetricsCollector::incrementCounter('http_requests_total', 100);
        MetricsCollector::incrementCounter('http_requests_errors_total', 15);

        $results = $manager->check();

        $this->assertTrue($results['queue_lag']['triggered']);
        $this->assertTrue($results['high_error_rate']['triggered']);

        $this->assertGreaterThanOrEqual(2, count($capturedLogs));
        $alertNames = array_column(array_column($capturedLogs, 'context'), 'alert_name');
        $this->assertContains('queue_lag', $alertNames);
        $this->assertContains('high_error_rate', $alertNames);
    }

    public function testAlertHistoryAndWebhookChannel(): void
    {
        $manager = new AlertManager();
        $webhookCalls = [];

        $manager->setWebhookUrl('https://alert.webhook.internal/notify', function (string $url, array $payload) use (&$webhookCalls) {
            $webhookCalls[] = ['url' => $url, 'payload' => $payload];
        });

        $this->assertSame('https://alert.webhook.internal/notify', $manager->getWebhookUrl());

        $manager->addRule(new AlertRule(
            'service_down',
            'critical',
            fn (): array => ['triggered' => true, 'message' => 'Service is down']
        ));

        $manager->check();

        $this->assertCount(1, $webhookCalls);
        $this->assertSame('https://alert.webhook.internal/notify', $webhookCalls[0]['url']);
        $this->assertSame('service_down', $webhookCalls[0]['payload']['name']);
        $this->assertSame('FIRING', $webhookCalls[0]['payload']['status']);

        $history = $manager->getHistory();
        $this->assertCount(1, $history);
        $this->assertSame('service_down', $history[0]['name']);
        $this->assertSame('FIRING', $history[0]['status']);

        $manager->clearHistory();
        $this->assertEmpty($manager->getHistory());
    }
}
