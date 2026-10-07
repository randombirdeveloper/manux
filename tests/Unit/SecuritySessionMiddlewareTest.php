<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Contracts\LoginSecurityInterface;
use App\Http\Middlewares\SecuritySessionMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SecuritySessionMiddlewareTest extends TestCase
{
    private function createHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'ok');
            }
        };
    }

    private function createSecurity(bool $revoked): LoginSecurityInterface
    {
        return new class ($revoked) implements LoginSecurityInterface {
            public function __construct(private readonly bool $revoked)
            {
            }
            public function currentSessionRevoked(int $userId): bool
            {
                return $this->revoked;
            }
            public function inspect(string $email, string $ipAddress): array
            {
                return [];
            }
            public function recordAttempt(string $email, string $ipAddress, string $userAgent, bool $successful, ?int $userId = null, string $country = '', string $city = ''): void
            {
            }
            public function sessions(int $userId): array
            {
                return [];
            }
            public function revokeSession(int $userId, string $sessionHash): bool
            {
                return true;
            }
        };
    }

    public function testActiveSessionPassesThrough(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 10;

        try {
            $middleware = new SecuritySessionMiddleware($this->createSecurity(false));
            $request = new Psr7Request('GET', '/forum');
            $response = $middleware->process($request, $this->createHandler());

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('ok', (string)$response->getBody());
        } finally {
            unset($_SESSION['user_id']);
        }
    }

    public function testRevokedSessionReturnsHxRedirectForHtmxRequest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 10;

        try {
            $middleware = new SecuritySessionMiddleware($this->createSecurity(true));
            $request = new Psr7Request('GET', '/forum', ['HX-Request' => 'true']);
            $response = $middleware->process($request, $this->createHandler());

            $this->assertSame(200, $response->getStatusCode());
            $this->assertTrue($response->hasHeader('HX-Redirect'));
            $this->assertFalse(isset($_SESSION['user_id']));
        } finally {
            unset($_SESSION['user_id']);
        }
    }

    public function testRevokedSessionReturns302ForStandardBrowserRequest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 10;

        try {
            $middleware = new SecuritySessionMiddleware($this->createSecurity(true));
            $request = new Psr7Request('GET', '/forum');
            $response = $middleware->process($request, $this->createHandler());

            $this->assertSame(302, $response->getStatusCode());
            $this->assertTrue($response->hasHeader('Location'));
            $this->assertFalse(isset($_SESSION['user_id']));
        } finally {
            unset($_SESSION['user_id']);
        }
    }

    public function testRevokedSessionReturns401ForJsonRequest(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 10;

        try {
            $middleware = new SecuritySessionMiddleware($this->createSecurity(true));
            $request = new Psr7Request('GET', '/api/v1/threads', ['Accept' => 'application/json']);
            $response = $middleware->process($request, $this->createHandler());

            $this->assertSame(401, $response->getStatusCode());
            $this->assertSame('application/json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
            $this->assertFalse(isset($_SESSION['user_id']));
        } finally {
            unset($_SESSION['user_id']);
        }
    }
}
