<?php

declare(strict_types=1);

namespace Tests\Integration\Web;

use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\DemoModeMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class LogoutAuthorizationTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        } else {
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        putenv('DEMO_MODE=false');
        $_ENV['DEMO_MODE'] = 'false';
    }

    public function testCsrfMiddlewareAcceptsCsrfTokenField(): void
    {
        CsrfMiddleware::ensureSessionStarted();
        $token = CsrfMiddleware::getToken();

        $request = (new Psr7Request('POST', route_path('logout')))
            ->withParsedBody(['csrf_token' => $token]);

        $middleware = new CsrfMiddleware();
        $handler = new class () implements RequestHandlerInterface {
            public bool $handled = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->handled = true;
                return new Psr7Response(302, ['Location' => '/']);
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($handler->handled);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testCsrfMiddlewareAcceptsUnderTokenField(): void
    {
        CsrfMiddleware::ensureSessionStarted();
        $token = CsrfMiddleware::getToken();

        $request = (new Psr7Request('POST', route_path('logout')))
            ->withParsedBody(['_token' => $token]);

        $middleware = new CsrfMiddleware();
        $handler = new class () implements RequestHandlerInterface {
            public bool $handled = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->handled = true;
                return new Psr7Response(302, ['Location' => '/']);
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($handler->handled);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function testDemoModeMiddlewareAllowsLogoutInDemoMode(): void
    {
        putenv('DEMO_MODE=true');
        $_ENV['DEMO_MODE'] = 'true';

        $settings = new SettingsSchemaManager();
        $settings->updateSetting('demo_mode', true);

        $middleware = new DemoModeMiddleware($settings);
        $request = new Psr7Request('POST', route_path('logout'));
        $handler = new class () implements RequestHandlerInterface {
            public bool $handled = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->handled = true;
                return new Psr7Response(302, ['Location' => '/']);
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($handler->handled);
        $this->assertSame(302, $response->getStatusCode());

        $settings->updateSetting('demo_mode', false);
    }
}
