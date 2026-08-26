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
        $controller = new AdminAuthController();
        $request = new Psr7Request('GET', '/admin/login');
        $response = $controller->showLogin($request);

        assert($response->getStatusCode() === 200, 'Admin login page status must be 200');
        $body = (string)$response->getBody();
        assert(str_contains($body, 'Admin Control Panel'), 'Login view must render Admin title');
        assert(str_contains($body, 'name="username"'), 'Login view must render username input');
    }

    public function testAdminAuthInvalidCredentials(): void
    {
        $controller = new AdminAuthController();
        $request = (new Psr7Request('POST', '/admin/login'))->withParsedBody([
            'username' => 'invalid_admin',
            'password' => 'wrong_password',
        ]);
        $response = $controller->login($request);

        assert($response->getStatusCode() === 401, 'Invalid admin login must return 401 status');
        $body = (string)$response->getBody();
        assert(str_contains($body, 'Invalid administrative credentials'), 'Login view must show error message');
    }

    public function testAdminDashboardRendersStandaloneAdminLayout(): void
    {
        $controller = new AdminBuilderWebController();
        $request = new Psr7Request('GET', '/admin');
        $response = $controller->dashboard($request);

        assert($response->getStatusCode() === 200, 'Dashboard status must be 200');
        $body = (string)$response->getBody();
        assert(str_contains($body, 'DarkPan'), 'Admin dashboard must render DarkPan brand');
        assert(str_contains($body, 'id="sidebar"'), 'Admin dashboard must render standalone admin sidebar layout');
        assert(!str_contains($body, 'Sign In') || str_contains($body, 'Sign In to Admin Panel'), 'Admin layout must not leak public navbar links');
    }
}
