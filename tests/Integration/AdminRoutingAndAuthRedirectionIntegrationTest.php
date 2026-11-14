<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

class AdminRoutingAndAuthRedirectionIntegrationTest extends TestCase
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

    public function testAdminDirHelperMatchesAdminPrefix(): void
    {
        $this->assertTrue(function_exists('admin_dir'), 'admin_dir helper function must exist');
        $this->assertSame(admin_prefix(), admin_dir(), 'admin_dir must match admin_prefix output');
    }

    public function testUnauthenticatedAdminAndAdminSlashRedirectsToLocalizedLoginWhenPrefixIsYonetim(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $level = ob_get_level();
        try {
            $requestAdmin = new Psr7Request('GET', route_path('admin.dashboard'));
            $responseAdmin = $app->handle($requestAdmin);

            $this->assertSame(302, $responseAdmin->getStatusCode(), 'GET /admin must return 302 redirect for unauthenticated visitor');
            $locationAdmin = $responseAdmin->getHeaderLine('Location');
            $this->assertStringContainsString(route_path('admin.login.post', [], 'tr'), $locationAdmin, 'GET /admin must redirect to localized admin login (/admin/giris)');

            $requestAdminSlash = new Psr7Request('GET', route_path('admin.dashboard'));
            $responseAdminSlash = $app->handle($requestAdminSlash);

            $this->assertSame(302, $responseAdminSlash->getStatusCode(), 'GET /admin/ must return 302 redirect for unauthenticated visitor');
            $locationAdminSlash = $responseAdminSlash->getHeaderLine('Location');
            $this->assertStringContainsString(route_path('admin.login.post', [], 'tr'), $locationAdminSlash, 'GET /admin/ must redirect to localized admin login (/admin/giris)');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminLoginPageReturns200WithoutRedirectLoop(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $level = ob_get_level();
        try {
            $request = new Psr7Request('GET', route_path('admin.login', [], 'tr'));
            $response = $app->handle($request);

            $this->assertSame(200, $response->getStatusCode(), 'Admin login page must return 200 OK without redirect loop');
            $body = (string)$response->getBody();
            $this->assertTrue(
                str_contains($body, 'admin') || str_contains($body, 'giris') || str_contains($body, 'login'),
                'Login page body must contain login form elements'
            );
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testUnauthenticatedHtmxRequestReturnsHxRedirect(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $level = ob_get_level();
        try {
            $request = new Psr7Request('GET', route_path('admin.dashboard'), ['HX-Request' => 'true']);
            $response = $app->handle($request);

            $this->assertSame(200, $response->getStatusCode(), 'HTMX unauthenticated admin request must return 200 OK');
            $this->assertTrue($response->hasHeader('HX-Redirect'), 'HTMX unauthenticated admin request must have HX-Redirect header');
            $hxRedirect = $response->getHeaderLine('HX-Redirect');
            $this->assertStringContainsString(route_path('admin.login.post', [], 'tr'), $hxRedirect, 'HX-Redirect header must point to localized admin login (/admin/giris)');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testUnauthenticatedJsonRequestReturns401(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $level = ob_get_level();
        try {
            $request = new Psr7Request('GET', route_path('admin.dashboard'), ['Accept' => 'application/json']);
            $response = $app->handle($request);

            $this->assertSame(401, $response->getStatusCode(), 'JSON unauthenticated admin request must return 401 Unauthorized');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testUnauthorizedMemberGets403WhileAuthorizedAdminGets200(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $em = Container::getInstance()->get(\App\Application\Contracts\EntityStoreInterface::class);
        $memberUser = $em->findOneBy(\App\Domain\Entities\User::class, ['username' => 'demo'])
            ?? $em->findOneBy(\App\Domain\Entities\User::class, ['username' => 'ahmet_yilmaz']);
        if ($memberUser === null) {
            $memberUser = new \App\Domain\Entities\User();
            $memberUser->username = 'test_member';
            $memberUser->email = 'test_member@example.com';
            $memberUser->password_hash = password_hash('password123', PASSWORD_ARGON2ID);
            $memberUser->role_id = 4;
            $em->persist($memberUser);
            $em->flush();
        }
        $memberId = (int)$memberUser->id;

        $level = ob_get_level();
        try {
            $_SESSION['user_id'] = $memberId;
            $_SESSION['role_id'] = 4;

            $requestMember = new Psr7Request('GET', route_path('admin.dashboard'));
            $responseMember = $app->handle($requestMember);

            $this->assertSame(403, $responseMember->getStatusCode(), 'Logged in member without admin privileges must receive 403 Forbidden on /admin');

            $_SESSION['user_id'] = 1;
            $_SESSION['role_id'] = 1;

            $requestAdmin = new Psr7Request('GET', route_path('admin.dashboard'));
            $responseAdmin = $app->handle($requestAdmin);

            $this->assertSame(200, $responseAdmin->getStatusCode(), 'Authorized administrator must receive 200 OK on /admin');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testOtherAdminRoutesExhibitSameRedirectionAndPermissionBehavior(): void
    {
        $settings = new SettingsSchemaManager();
        $settings->updateSettings(['admin_route_prefix' => 'yonetim']);

        $app = \App\Core\FileLoader::load('bootstrap.app');

        $em = Container::getInstance()->get(\App\Application\Contracts\EntityStoreInterface::class);
        $memberUser = $em->findOneBy(\App\Domain\Entities\User::class, ['username' => 'demo'])
            ?? $em->findOneBy(\App\Domain\Entities\User::class, ['username' => 'ahmet_yilmaz']);
        $memberId = $memberUser !== null ? (int)$memberUser->id : 2;

        $level = ob_get_level();
        try {
            $_SESSION = [];
            $requestUnauth = new Psr7Request('GET', route_path('admin.members.store'));
            $responseUnauth = $app->handle($requestUnauth);

            $this->assertSame(302, $responseUnauth->getStatusCode(), 'Unauthenticated /admin/members must return 302 redirect');
            $this->assertStringContainsString(route_path('admin.login.post', [], 'tr'), $responseUnauth->getHeaderLine('Location'));

            $_SESSION['user_id'] = $memberId;
            $_SESSION['role_id'] = 4;
            $requestMember = new Psr7Request('GET', route_path('admin.members.store'));
            $responseMember = $app->handle($requestMember);

            $this->assertSame(403, $responseMember->getStatusCode(), 'Unauthorized member must receive 403 on /admin/members');

            $_SESSION['user_id'] = 1;
            $_SESSION['role_id'] = 1;
            $requestAdmin = new Psr7Request('GET', route_path('admin.members.store'));
            $responseAdmin = $app->handle($requestAdmin);

            $this->assertSame(200, $responseAdmin->getStatusCode(), 'Authorized admin must receive 200 on /admin/members');
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAlreadyLoggedInAdminVisitingLoginReturnsAlreadyLoggedInView(): void
    {
        $app = \App\Core\FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $_SESSION['user_id'] = 1;
            $_SESSION['role_id'] = 1;
            $_SESSION['user_name'] = 'Admin';
            $request = new Psr7Request('GET', route_path('admin.login', [], 'tr'));
            $response = $app->handle($request);
            $this->assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            $this->assertStringContainsString('admin-login-status-title', $body);
            $this->assertStringContainsString(route_path('admin.dashboard'), $body);
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminLoginSuccessEmitsCookieAndAllowsDashboardAccess(): void
    {
        $app = \App\Core\FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $_SESSION = [];
            $csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
            $loginRequest = (new Psr7Request(
                'POST',
                route_path('admin.login.post', [], 'tr'),
                ['Origin' => 'http://localhost', 'Host' => 'localhost']
            ))->withParsedBody([
                'username' => 'admin',
                'password' => (string)($_ENV['ADMIN_INITIAL_PASSWORD'] ?? 'admin123'),
                '_token' => $csrfToken,
            ]);
            $loginResponse = $app->handle($loginRequest);
            $this->assertSame(302, $loginResponse->getStatusCode());
            $this->assertTrue($loginResponse->hasHeader('Set-Cookie'));
            $cookieHeader = $loginResponse->getHeaderLine('Set-Cookie');
            $this->assertNotEmpty($cookieHeader);

            $dashRequest = new Psr7Request('GET', route_path('admin.dashboard'));
            $dashResponse = $app->handle($dashRequest);
            $this->assertSame(200, $dashResponse->getStatusCode());
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testAdminLogoutClearsSessionAndRedirects(): void
    {
        $app = \App\Core\FileLoader::load('bootstrap.app');
        $level = ob_get_level();
        try {
            $_SESSION['user_id'] = 1;
            $_SESSION['role_id'] = 1;
            $logoutRequest = (new Psr7Request(
                'POST',
                route_path('admin.logout', [], 'tr'),
                ['Origin' => 'http://localhost', 'Host' => 'localhost']
            ))->withParsedBody(['_token' => \App\Http\Middlewares\CsrfMiddleware::getToken()]);
            $logoutResponse = $app->handle($logoutRequest);
            $this->assertSame(302, $logoutResponse->getStatusCode());
            $this->assertArrayNotHasKey('user_id', $_SESSION);

            $dashRequest = new Psr7Request('GET', route_path('admin.dashboard'));
            $dashResponse = $app->handle($dashRequest);
            $this->assertSame(302, $dashResponse->getStatusCode());
            $this->assertStringContainsString(route_path('admin.login.post', [], 'tr'), $dashResponse->getHeaderLine('Location'));
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
