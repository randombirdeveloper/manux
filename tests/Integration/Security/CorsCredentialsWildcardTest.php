<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Core\Config;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class CorsCredentialsWildcardTest extends TestCase
{
    private array $originalAllowedOrigins;
    private bool $originalSupportsCredentials;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalAllowedOrigins = (array)Config::get('cors.allowed_origins', ['*']);
        $this->originalSupportsCredentials = (bool)Config::get('cors.supports_credentials', true);
    }

    protected function tearDown(): void
    {
        Config::set('cors.allowed_origins', $this->originalAllowedOrigins);
        Config::set('cors.supports_credentials', $this->originalSupportsCredentials);
        parent::tearDown();
    }

    public function testWildcardOriginsRejectsUntrustedOriginWhenCredentialsEnabled(): void
    {
        Config::set('cors.allowed_origins', ['*']);
        Config::set('cors.supports_credentials', true);

        $middleware = new CorsMiddleware();
        $request = (new Psr7Request('GET', '/api/v1/user/preferences'))->withHeader('Origin', 'https://attacker.example');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'application/json'], '{"ok":true}');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));
    }

    public function testEmptyOriginAllowlistRejectsCrossOriginRequest(): void
    {
        Config::set('cors.allowed_origins', []);
        Config::set('cors.supports_credentials', false);

        $middleware = new CorsMiddleware();
        $request = (new Psr7Request('GET', '/api/v1/user/preferences'))->withHeader('Origin', 'https://unconfigured.example');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'application/json'], '{"ok":true}');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertFalse($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));
    }

    public function testExplicitAllowedOriginIsPermittedWithCredentials(): void
    {
        Config::set('cors.allowed_origins', ['https://trusted.example.com']);
        Config::set('cors.supports_credentials', true);

        $middleware = new CorsMiddleware();
        $request = (new Psr7Request('GET', '/api/v1/user/preferences'))->withHeader('Origin', 'https://trusted.example.com');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'application/json'], '{"ok":true}');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertSame('https://trusted.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertSame('true', $response->getHeaderLine('Access-Control-Allow-Credentials'));
    }

    public function testWildcardOriginPermittedWhenCredentialsDisabled(): void
    {
        Config::set('cors.allowed_origins', ['*']);
        Config::set('cors.supports_credentials', false);

        $middleware = new CorsMiddleware();
        $request = (new Psr7Request('GET', '/api/v1/topic-templates'))->withHeader('Origin', 'https://public-client.example');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, ['Content-Type' => 'application/json'], '{"ok":true}');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertSame('https://public-client.example', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertFalse($response->hasHeader('Access-Control-Allow-Credentials'));
    }
}
