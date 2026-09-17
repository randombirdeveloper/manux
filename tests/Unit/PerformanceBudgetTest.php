<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Metrics\MetricsCollector;
use App\Monitoring\PerformanceBudget;
use PHPUnit\Framework\TestCase;

final class PerformanceBudgetTest extends TestCase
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

    public function testMatchesPrefixAndEnforcesBudget(): void
    {
        $budget = new PerformanceBudget();

        $this->assertSame(200.0, $budget->getBudget(route_path('api.v1.post.threads')));
        $this->assertSame(500.0, $budget->getBudget('/admin/dashboard'));
        $this->assertSame(1000.0, $budget->getBudget('/threads/show'));

        $this->assertTrue($budget->check(route_path('api.v1.post.threads'), 150.0));
        $this->assertEmpty($budget->getViolations());
        $this->assertSame(0, MetricsCollector::getCounter('performance_budget_exceeded', ['path' => route_path('api.v1.post.threads')]));
    }

    public function testExceededBudgetTriggersCounterAndRecordsViolation(): void
    {
        $budget = new PerformanceBudget();

        $result = $budget->check('/api/v1/users', 350.0);
        $this->assertFalse($result);

        $violations = $budget->getViolations();
        $this->assertCount(1, $violations);
        $this->assertSame('/api/v1/users', $violations[0]['path']);
        $this->assertSame(350.0, $violations[0]['duration']);
        $this->assertSame(200.0, $violations[0]['budget']);

        $this->assertSame(1, MetricsCollector::getCounter('performance_budget_exceeded', ['path' => '/api/v1/users']));

        $budget->clearViolations();
        $this->assertEmpty($budget->getViolations());
    }

    public function testCustomBudgetOverrides(): void
    {
        $budget = new PerformanceBudget([
            '/export/' => 5000.0,
        ]);

        $this->assertSame(5000.0, $budget->getBudget('/export/csv'));
        $this->assertSame(1000.0, $budget->getBudget('/other/path'));

        $budget->setBudget(route_path('search.results'), 300.0);
        $this->assertSame(300.0, $budget->getBudget(route_path('search.results') . '?q=php'));
    }
}
