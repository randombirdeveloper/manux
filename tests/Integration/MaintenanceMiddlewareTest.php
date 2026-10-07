<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Middlewares\MaintenanceMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Infrastructure\Services\DefaultMaintenanceManager;
use App\Services\ThemeResolutionService;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class MaintenanceMiddlewareTest extends TestCase
{
    private SettingsSchemaManager $settings;
    private MaintenanceManagerInterface $manager;
    private RequestHandlerInterface $dummyHandler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = new SettingsSchemaManager();
        $this->manager = new DefaultMaintenanceManager(null, $this->settings);

        $this->dummyHandler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'text/html'], 'OK');
            }
        };
    }

    public function testInactiveMaintenanceAllowsRequests(): void
    {
        $this->settings->updateSetting('maintenance_mode', '0');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = new Psr7Request('GET', '/');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', (string)$response->getBody());
    }

    public function testActiveMaintenanceBlocksGuestWith503Html(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = new Psr7Request('GET', '/topics');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('300', $response->getHeaderLine('Retry-After'));
        self::assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testActiveMaintenanceBlocksApiRequestWith503Json(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_start_at', '');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = (new Psr7Request('GET', '/api/v1/threads'))->withHeader('Accept', 'application/json');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('300', $response->getHeaderLine('Retry-After'));
        self::assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));

        $data = json_decode((string)$response->getBody(), true);
        self::assertIsArray($data);
        self::assertFalse($data['success']);
        self::assertSame('active', $data['maintenance']['status']);
    }

    public function testActiveMaintenanceRedirectsHtmxRequest(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = (new Psr7Request('GET', '/feed/discover'))->withHeader('HX-Request', 'true');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('/', $response->getHeaderLine('HX-Redirect'));
    }

    public function testActiveMaintenanceAllowsWhitelistedIpWithBypassCookie(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.100');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = (new Psr7Request('GET', '/topics'))
            ->withServerParams(['REMOTE_ADDR' => '192.168.1.100'])
            ->withCookieParams(['maintenance_bypass' => 'always']);

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', (string)$response->getBody());
    }

    public function testActiveMaintenanceAllowsWhitelistedIpForJsonRequests(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.100');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = (new Psr7Request('GET', '/api/v1/threads'))
            ->withServerParams(['REMOTE_ADDR' => '192.168.1.100'])
            ->withHeader('Accept', 'application/json');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', (string)$response->getBody());
    }

    public function testActiveMaintenanceShowsPromptToWhitelistedIpWithoutCookie(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');
        $this->settings->updateSetting('maintenance_allowed_ips', '192.168.1.100');

        $middleware = new MaintenanceMiddleware($this->manager);
        $request = (new Psr7Request('GET', '/topics'))
            ->withServerParams(['REMOTE_ADDR' => '192.168.1.100']);

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(503, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testActiveMaintenanceAllowsAdminUser(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        $_SESSION['user_id'] = 1;

        $auth = $this->createMock(PrincipalAuthorizationInterface::class);
        $auth->method('allows')->willReturn(true);

        $middleware = new MaintenanceMiddleware($this->manager, $auth);
        $request = new Psr7Request('GET', '/admin/dashboard');

        $response = $middleware->process($request, $this->dummyHandler);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('OK', (string)$response->getBody());

        unset($_SESSION['user_id']);
    }

    public function testExemptRoutesPassThrough(): void
    {
        $this->settings->updateSetting('maintenance_mode', '1');

        $middleware = new MaintenanceMiddleware($this->manager);

        $exemptPaths = [
            '/test/maintenance',
            '/api/v1/maintenance/status',
            '/api/v1/user/theme-preferences',
            '/health',
            '/assets/dist/app.js',
            '/favicon.ico',
        ];

        foreach ($exemptPaths as $path) {
            $req = new Psr7Request('GET', $path);
            $res = $middleware->process($req, $this->dummyHandler);
            self::assertSame(200, $res->getStatusCode(), "Failed for path: {$path}");
        }
    }

    protected function tearDown(): void
    {
        $this->settings->updateSetting('maintenance_mode', '0');
        $this->settings->updateSetting('maintenance_start_at', '');
        $this->settings->updateSetting('maintenance_allowed_ips', '');
        SettingsSchemaManager::$dbCache = null;
        unset($_SESSION['user_id'], $_SESSION['maintenance_bypass']);
        parent::tearDown();
    }
}
