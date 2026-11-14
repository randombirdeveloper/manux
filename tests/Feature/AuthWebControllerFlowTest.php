<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Web\AuthWebController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

class AuthWebControllerFlowTest extends TestCase
{
    private AuthWebController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        $this->controller = app(AuthWebController::class);
    }

    public function testLoginRendersStandaloneAuthLayoutWithoutForumShell(): void
    {
        $request = new Psr7Request('GET', route_path('login'));
        $response = $this->controller->showLogin($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('auth-layout', $body);
        $this->assertStringContainsString('hx-boost:inherited="true"', $body);
        $this->assertStringContainsString('auth-card', $body);
        $this->assertStringContainsString('login-identifier', $body);
        $this->assertStringContainsString('login-password', $body);
        $this->assertStringContainsString('login-remember', $body);

        $this->assertStringNotContainsString('layout-sidebar', $body);
        $this->assertStringNotContainsString('site-header', $body);
        $this->assertStringNotContainsString('mobile-bottom-bar', $body);
        $this->assertStringNotContainsString('theme-customizer', $body);
        $this->assertStringNotContainsString('live-designer', $body);
        $this->assertStringNotContainsString('notification-drawer', $body);
        $this->assertStringNotContainsString('forum-statistics', $body);
    }

    public function testRegisterStep1RendersStandaloneAuthLayout(): void
    {
        $request = new Psr7Request('GET', route_path('register'));
        $response = $this->controller->showRegister($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('auth-layout', $body);
        $this->assertStringContainsString('auth-steps', $body);
        $this->assertStringContainsString('reg-username', $body);
        $this->assertStringContainsString('reg-email', $body);
        $this->assertStringContainsString('name="flow_id"', $body);

        $this->assertStringNotContainsString('layout-sidebar', $body);
        $this->assertStringNotContainsString('site-header', $body);
        $this->assertStringNotContainsString('mobile-bottom-bar', $body);
    }

    public function testForgotPasswordRendersStandaloneAuthLayout(): void
    {
        $request = new Psr7Request('GET', route_path('password.request'));
        $response = $this->controller->showForgotPassword($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('auth-layout', $body);
        $this->assertStringContainsString('reset-email', $body);
        $this->assertStringNotContainsString('layout-sidebar', $body);
    }

    public function testVerificationNoticeRendersStandaloneAuthLayout(): void
    {
        $_SESSION['unverified_user_id'] = 1;
        $_SESSION['unverified_user_email'] = 'test@example.com';

        $request = new Psr7Request('GET', '/email/verify');
        $response = $this->controller->showVerificationNotice($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('auth-layout', $body);
        $this->assertStringContainsString('verification-resend-area', $body);
        $this->assertStringNotContainsString('layout-sidebar', $body);
    }
}
