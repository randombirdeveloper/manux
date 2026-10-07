<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Settings\SettingsSchemaManager;
use Tests\Fixtures\PrincipalAuthorizationFake;

class DynamicAdminPrefixTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'admin']);
    }

    public function testAdminPrefixDefaultsToAdmin(): void
    {
        $prefix = admin_prefix();
        $this->assertEquals('admin', $prefix, 'Default admin prefix should be admin');
        $this->assertStringContainsString('admin/login', admin_url('login'), 'admin_url should construct site url with prefix');
    }

    public function testChangingAdminPrefixInSettingsUpdatesRoutesAndUrls(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $this->assertEquals('yonetim', admin_prefix(), 'admin_prefix should reflect updated setting');
        $this->assertStringContainsString('yonetim/dashboard', admin_url('dashboard'), 'admin_url should use new prefix');

        $loginRouteUrl = route('admin.login');
        $this->assertNotEmpty($loginRouteUrl);

        $settings->updateSettings(['admin_route_prefix' => 'admin']);
        $this->assertEquals('admin', admin_prefix(), 'admin_prefix should reset back to admin');
    }

    public function testAdminAuthMiddlewareEnforcesCustomPrefix(): void
    {
        $_SESSION = [];

        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'panel']);

        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake());
        $request = new Psr7Request('GET', '/panel/dashboard');

        $response = $middleware->process($request, new class () implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \App\Http\Psr7Response(200);
            }
        });

        $this->assertEquals(302, $response->getStatusCode(), 'Middleware should enforce auth on custom prefix');
        $this->assertStringContainsString('login', $response->getHeaderLine('Location'), 'Middleware should redirect to custom login path');

        $settings->updateSettings(['admin_route_prefix' => 'admin']);
    }
}
