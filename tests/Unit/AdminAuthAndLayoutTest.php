<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Web\AdminBuilderWebController;
use App\Http\Psr7Request;
use App\View\TemplateEngine;

class AdminAuthAndLayoutTest extends TestCase
{
    public function testAdminAuthFormRendering(): void
    {
        $controller = app(AdminAuthController::class);
        $request = new Psr7Request('GET', route_path('admin.login'));
        $response = $controller->showLogin($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString(__('admin.login.title'), $body);
        $this->assertStringContainsString("name='username'", $body);
    }

    public function testAdminAuthInvalidCredentials(): void
    {
        $controller = app(AdminAuthController::class);
        $request = (new Psr7Request('POST', route_path('admin.login.post')))->withParsedBody([
            'username' => 'invalid_admin',
            'password' => 'wrong_password',
        ]);
        $response = $controller->login($request);

        $this->assertSame(401, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString(__('messages.invalid_credentials'), $body);
    }

    public function testAdminDashboardRendersStandaloneAdminLayout(): void
    {
        $controller = new AdminBuilderWebController();
        $request = new Psr7Request('GET', route_path('admin.dashboard'));
        $response = $controller->dashboard($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        $this->assertStringContainsString(__('admin.common.default_site_name'), $body);
        $this->assertStringContainsString("id='sidebar'", $body);
        $this->assertStringNotContainsString('href="' . route_path('login') . '"', $body);
    }
}
