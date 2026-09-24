<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Auth\AdminAuthService;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class AdminLoginPosterWallTest extends TestCase
{
    public function testLoginViewRendersPosterWallAndAppearanceElements(): void
    {
        $userRepo = $this->createMock(UserRepositoryInterface::class);
        $authz = $this->createMock(PrincipalAuthorizationInterface::class);
        $authz->method('allows')->willReturn(false);

        $authService = new AdminAuthService($userRepo, $authz);
        $passwordResetManager = $this->createMock(\App\Auth\PasswordResetManager::class);
        $mailer = $this->createMock(\App\Notifications\MailerInterface::class);
        $responder = new AdminResponder();
        $translator = new Translator();

        $controller = new AdminAuthController(
            $authService,
            $passwordResetManager,
            $mailer,
            $responder,
            $translator
        );

        $request = new Psr7Request('GET', '/admin/login');
        $response = $controller->showLogin($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('admin-login-body', $body);
        $this->assertStringContainsString('admin-login-wall-viewport', $body);
        $this->assertStringContainsString('admin-login-wall', $body);
        $this->assertStringContainsString('poster-track', $body);
        $this->assertStringContainsString('data-src=', $body);
        $this->assertStringContainsString('admin-login-overlay', $body);
        $this->assertStringContainsString('admin-login-spotlight', $body);
        $this->assertStringContainsString('admin-login-appearance-toggle', $body);
        $this->assertStringContainsString('admin-login-appearance-drawer', $body);

        $posterImgCount = substr_count($body, 'admin-login-poster-img');
        $this->assertLessThanOrEqual(96, $posterImgCount);
        $this->assertGreaterThanOrEqual(1, $posterImgCount);
    }

    public function testAlreadyLoggedInViewRendersPosterWall(): void
    {
        $userRepo = $this->createMock(UserRepositoryInterface::class);
        $authz = $this->createMock(PrincipalAuthorizationInterface::class);
        $authz->method('allows')->willReturn(true);

        $authService = new AdminAuthService($userRepo, $authz);
        $passwordResetManager = $this->createMock(\App\Auth\PasswordResetManager::class);
        $mailer = $this->createMock(\App\Notifications\MailerInterface::class);
        $responder = new AdminResponder();
        $translator = new Translator();

        $controller = new AdminAuthController(
            $authService,
            $passwordResetManager,
            $mailer,
            $responder,
            $translator
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 1;

        $request = new Psr7Request('GET', '/admin/login');
        $response = $controller->showLogin($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('admin-login-body', $body);
        $this->assertStringContainsString('admin-login-wall-viewport', $body);
        $this->assertStringContainsString('admin-login-wall', $body);
    }
}

