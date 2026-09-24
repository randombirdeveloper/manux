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

    public function testAdminAuthInvalidCredentialsAjax(): void
    {
        $controller = app(AdminAuthController::class);
        $request = (new Psr7Request('POST', route_path('admin.login.post'), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]))->withParsedBody([
            'username' => 'invalid_admin',
            'password' => 'wrong_password',
        ]);
        $response = $controller->login($request);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString('application/json', $response->getHeaderLine('Content-Type'));
        $data = json_decode((string)$response->getBody(), true);
        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
        $this->assertSame(__('admin.login.login_failed_title'), $data['title']);
        $this->assertSame(__('messages.invalid_credentials'), $data['error']);
    }

    public function testAdminAuthEmptyCredentialsAjax(): void
    {
        $controller = app(AdminAuthController::class);
        $request = (new Psr7Request('POST', route_path('admin.login.post'), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]))->withParsedBody([
            'username' => '',
            'password' => '',
        ]);
        $response = $controller->login($request);

        $this->assertSame(400, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
        $this->assertSame(__('admin.login.login_failed_title'), $data['title']);
        $this->assertSame(__('admin.login.validation_required'), $data['error']);
    }

    public function testAdminAuthValidCredentialsAjax(): void
    {
        $user = new \App\Domain\Entities\User([
            'id' => 1,
            'username' => 'test_admin',
            'email' => 'admin@test.com',
            'role_id' => 1,
            'demo_user' => false,
            'password_hash' => password_hash('secret123', PASSWORD_ARGON2ID),
        ]);
        $userRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        $userRepo->method('findByUsername')->willReturn($user);

        $authz = $this->createMock(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
        $authz->method('allows')->willReturn(true);

        $authService = new \App\Application\Admin\Auth\AdminAuthService($userRepo, $authz);

        $passwordResetManager = $this->createMock(\App\Auth\PasswordResetManager::class);
        $mailer = $this->createMock(\App\Notifications\MailerInterface::class);
        $responder = new \App\Http\Responders\AdminResponder();
        $translator = new \App\I18n\Translator();

        $controller = new AdminAuthController(
            $authService,
            $passwordResetManager,
            $mailer,
            $responder,
            $translator
        );

        $request = (new Psr7Request('POST', route_path('admin.login.post'), [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json',
        ]))->withParsedBody([
            'username' => 'test_admin',
            'password' => 'secret123',
        ]);
        $response = $controller->login($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertIsArray($data);
        $this->assertTrue($data['success']);
        $this->assertSame(__('admin.login.login_success_title'), $data['title']);
        $this->assertSame(__('admin.login.login_success'), $data['message']);
        $this->assertSame(route('admin.dashboard'), $data['redirect']);
        $this->assertNotEmpty($response->getHeader('Set-Cookie'));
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
