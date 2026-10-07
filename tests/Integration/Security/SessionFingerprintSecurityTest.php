<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Application\Contracts\LoginSecurityInterface;
use App\Http\Middlewares\SecuritySessionMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Security\SessionManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SessionFingerprintSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_destroy();
        }
        parent::tearDown();
    }

    public function testMatchingFingerprintPassesThroughMiddleware(): void
    {
        $ip = '192.168.1.50';
        $ua = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36';

        $_SESSION['user_id'] = 10;
        SessionManager::bindFingerprint($ip, $ua);

        $securityMock = $this->createMock(LoginSecurityInterface::class);
        $securityMock->method('currentSessionRevoked')->willReturn(false);

        $middleware = new SecuritySessionMiddleware($securityMock);
        $request = (new Psr7Request('GET', '/forum'))
            ->withHeader('User-Agent', $ua);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(10, $_SESSION['user_id'] ?? null);
    }

    public function testMismatchedFingerprintRevokesSessionAndRedirects(): void
    {
        $originalIp = '192.168.1.50';
        $originalUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)';
        $hijackerUa = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X)';

        $_SESSION['user_id'] = 25;
        $_SESSION['username'] = 'victim';
        SessionManager::bindFingerprint($originalIp, $originalUa);

        $securityMock = $this->createMock(LoginSecurityInterface::class);
        $securityMock->method('currentSessionRevoked')->willReturn(false);

        $middleware = new SecuritySessionMiddleware($securityMock);
        $request = (new Psr7Request('GET', '/forum'))
            ->withHeader('User-Agent', $hijackerUa);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNull($_SESSION['user_id'] ?? null);
    }
}
