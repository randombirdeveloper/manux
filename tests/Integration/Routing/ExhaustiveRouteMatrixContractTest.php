<?php

declare(strict_types=1);

namespace Tests\Integration\Routing;

use PHPUnit\Framework\TestCase;

final class ExhaustiveRouteMatrixContractTest extends TestCase
{
    private array $routes;

    protected function setUp(): void
    {
        $this->routes = require __DIR__ . '/../../../routes/route_registry.php';
    }

    public function testRouteRegistryContainsCompleteRouteCatalog(): void
    {
        self::assertGreaterThanOrEqual(300, count($this->routes));
    }

    public function testEveryRouteHasValidStructureAndCallableHandler(): void
    {
        $validMethods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];

        foreach ($this->routes as $name => $definition) {
            self::assertIsArray($definition, "Route {$name} must be an array");
            self::assertNotEmpty($definition['methods'] ?? [], "Route {$name} must define HTTP methods");

            foreach ($definition['methods'] as $method) {
                self::assertContains(strtoupper((string)$method), $validMethods, "Route {$name} has invalid HTTP method {$method}");
            }

            $path = $definition['slug'] ?? ($definition['path'] ?? null);
            self::assertNotNull($path, "Route {$name} must define a path or slug");
            if ($path !== '') {
                self::assertStringStartsWith('/', $path, "Route {$name} path must start with '/'");
            }

            $callback = $definition['callback'] ?? null;
            self::assertNotNull($callback, "Route {$name} must define a callback");

            if (is_array($callback)) {
                [$class, $action] = $callback;
                self::assertTrue(class_exists((string)$class), "Route {$name} controller class {$class} does not exist");
                self::assertTrue(method_exists((string)$class, (string)$action), "Route {$name} controller action {$class}::{$action} does not exist");
            } elseif (is_string($callback)) {
                self::assertTrue(class_exists($callback) || function_exists($callback), "Route {$name} callback {$callback} does not exist");
            }
        }
    }

    public function testThreadsSummarizeRouteContract(): void
    {
        self::assertArrayHasKey('threads.summarize', $this->routes);
        $route = $this->routes['threads.summarize'];

        self::assertSame(['POST'], $route['methods']);
        self::assertSame('/threads/{id}/summarize', $route['slug']);
        self::assertSame(\App\Plugins\AiAssistantPlugin\Controllers\AiAssistantController::class, $route['callback'][0]);
        self::assertSame('summarize', $route['callback'][1]);
        self::assertSame('ai_assistant', $route['plugin'] ?? null);
    }

    public function testMetricsRouteContract(): void
    {
        self::assertArrayHasKey('metrics', $this->routes);
        $route = $this->routes['metrics'];

        self::assertSame(['GET'], $route['methods']);
        self::assertSame('/metrics', $route['slug']);
        self::assertSame(\App\Http\Controllers\MetricsController::class, $route['callback'][0]);
        self::assertSame('index', $route['callback'][1]);
    }

    public function testCustomPagesShowRouteContract(): void
    {
        self::assertArrayHasKey('custom_pages.show', $this->routes);
        $route = $this->routes['custom_pages.show'];

        self::assertSame(['GET'], $route['methods']);
        self::assertSame('/pages/{slug}', $route['slug']);
        self::assertSame(\App\Plugins\PageBuilderPlugin\Controllers\CustomPageWebController::class, $route['callback'][0]);
        self::assertSame('show', $route['callback'][1]);
    }

    public function testLiveInteractionsRoutesContract(): void
    {
        $typing = $this->routes['api.v1.post.threads.id.typing'] ?? null;
        self::assertNotNull($typing);
        self::assertSame(['POST'], $typing['methods']);
        self::assertSame('/api/v1/threads/{id}/typing', $typing['path']);
        self::assertSame(\App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController::class, $typing['callback'][0]);
        self::assertSame('typing', $typing['callback'][1]);

        $presence = $this->routes['api.v1.post.threads.id.presence'] ?? null;
        self::assertNotNull($presence);
        self::assertSame(['POST'], $presence['methods']);
        self::assertSame('/api/v1/threads/{id}/presence', $presence['path']);
        self::assertSame('presence', $presence['callback'][1]);

        $leave = $this->routes['api.v1.delete.threads.id.presence'] ?? null;
        self::assertNotNull($leave);
        self::assertSame(['DELETE'], $leave['methods']);
        self::assertSame('leave', $leave['callback'][1]);

        $vote = $this->routes['api.v1.post.threads.id.live_vote'] ?? null;
        self::assertNotNull($vote);
        self::assertSame(['POST'], $vote['methods']);
        self::assertSame('/api/v1/threads/{id}/live-vote', $vote['path']);
        self::assertSame('vote', $vote['callback'][1]);
    }

    public function testReportsStoreRouteContract(): void
    {
        self::assertArrayHasKey('api.v1.post.reports', $this->routes);
        $route = $this->routes['api.v1.post.reports'];

        self::assertSame(['POST'], $route['methods']);
        self::assertSame('/api/v1/reports', $route['path']);
        self::assertSame(\App\Http\Controllers\Api\V1\ReportApiController::class, $route['callback'][0]);
        self::assertSame('store', $route['callback'][1]);
        self::assertTrue($route['authenticated']);
    }

    public function testApiV2VersionRouteContract(): void
    {
        self::assertArrayHasKey('api.v2.get.version', $this->routes);
        $route = $this->routes['api.v2.get.version'];

        self::assertSame(['GET'], $route['methods']);
        self::assertSame('/api/v2/version', $route['path']);
        self::assertSame(\App\Http\Controllers\Api\V2\VersionApiController::class, $route['callback'][0]);
        self::assertSame('show', $route['callback'][1]);
    }

    public function testAdminAuditLogsRouteContract(): void
    {
        self::assertArrayHasKey('api.v1.get.admin.audit_logs', $this->routes);
        $route = $this->routes['api.v1.get.admin.audit_logs'];

        self::assertSame(['GET'], $route['methods']);
        self::assertSame('/api/v1/admin/audit-logs', $route['path']);
        self::assertSame(\App\Http\Controllers\Api\V1\AuditApiController::class, $route['callback'][0]);
        self::assertSame('index', $route['callback'][1]);
        self::assertTrue($route['authenticated']);
        self::assertSame('system.admin_access', $route['permission']);
    }
}
