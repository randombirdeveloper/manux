<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class CspSecurityHeaderTest extends TestCase
{
    public function testSecurityHeadersMiddlewareDisallowsUnsafeInlineAndEval(): void
    {
        $middleware = new SecurityHeadersMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new class implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertTrue($response->hasHeader('Content-Security-Policy'));
        $csp = $response->getHeaderLine('Content-Security-Policy');

        self::assertStringNotContainsString("'unsafe-inline'", $csp);
        self::assertStringNotContainsString("'unsafe-eval'", $csp);
    }
}
