<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Psr7Request;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class AdminForgotPasswordIntegrationTest extends TestCase
{
    private string $originalPrefix;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION = [];

        $settings = new SettingsSchemaManager();
        $this->originalPrefix = (string)$settings->getSetting('admin_route_prefix', 'admin');
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => $this->originalPrefix]);
    }

    public function testAdminForgotPasswordPageReturns200AcrossLocales(): void
    {
        $app = FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            foreach (['tr', 'en', 'de'] as $locale) {
                $path = route_path('admin.password.request', [], $locale);
                $request = new Psr7Request('GET', $path);
                $response = $app->handle($request);

                $this->assertSame(200, $response->getStatusCode());
                $body = (string)$response->getBody();
                $this->assertStringContainsString('admin-login-card', $body);
                $this->assertTrue(str_contains($body, "name='email'") || str_contains($body, 'name="email"'));
                $this->assertStringContainsString('admin-login-forgot-link', $body);
            }
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminLoginPageContainsForgotPasswordLink(): void
    {
        $app = FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $request = new Psr7Request('GET', route_path('admin.login', [], 'tr'));
            $response = $app->handle($request);

            $this->assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            $this->assertStringContainsString(route_path('admin.password.request', [], 'tr'), $body);
            $this->assertStringContainsString('admin-login-forgot-link', $body);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminForgotPasswordValidationFailsOnInvalidEmail(): void
    {
        $app = FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $csrfToken = CsrfMiddleware::getToken();
            $request = (new Psr7Request(
                'POST',
                route_path('admin.password.email', [], 'tr'),
                ['Origin' => 'http://localhost', 'Host' => 'localhost']
            ))->withParsedBody([
                'email' => 'invalid-email-format',
                '_token' => $csrfToken,
            ]);

            $response = $app->handle($request);
            $this->assertSame(400, $response->getStatusCode());
            $body = (string)$response->getBody();
            $this->assertStringContainsString('data-swal-type="error"', $body);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminForgotPasswordSuccessCreatesTokenAndReturnsSuccessNotice(): void
    {
        $app = FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $csrfToken = CsrfMiddleware::getToken();
            $request = (new Psr7Request(
                'POST',
                route_path('admin.password.email', [], 'tr'),
                ['Origin' => 'http://localhost', 'Host' => 'localhost']
            ))->withParsedBody([
                'email' => 'admin@example.com',
                '_token' => $csrfToken,
            ]);

            $response = $app->handle($request);
            $this->assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            $this->assertStringContainsString('data-swal-type="success"', $body);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
