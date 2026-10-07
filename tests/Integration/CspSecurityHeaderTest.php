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
    private string|false $originalAppDebug;

    protected function setUp(): void
    {
        $this->originalAppDebug = $_ENV['APP_DEBUG'] ?? false;
    }

    protected function tearDown(): void
    {
        if ($this->originalAppDebug === false) {
            unset($_ENV['APP_DEBUG']);
            return;
        }

        $_ENV['APP_DEBUG'] = $this->originalAppDebug;
    }

    public function testSecurityHeadersMiddlewareDisallowsUnsafeInlineAndEval(): void
    {
        $_ENV['APP_DEBUG'] = 'false';
        $middleware = new SecurityHeadersMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new class () implements RequestHandlerInterface {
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

    public function testDebugModeAllowsInlineStyles(): void
    {
        $_ENV['APP_DEBUG'] = 'true';
        $middleware = new SecurityHeadersMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        $csp = $response->getHeaderLine('Content-Security-Policy');

        self::assertStringContainsString("style-src 'self'", $csp);
        self::assertStringContainsString("'unsafe-inline'", $csp);
        self::assertStringNotContainsString("'sha256-", $csp);
        self::assertStringNotContainsString('https://cdn.tailwindcss.com', $csp);
    }

    public function testCspInjectsNonceAndHashesDynamically(): void
    {
        $_ENV['APP_DEBUG'] = 'false';
        $nonceProvider = new \App\Http\Security\CspNonceProvider('testnonce12345');
        \App\Http\Security\CspStyleRegistry::register('sha256-customHashValueForTestingOnly=');
        $nonceProvider->addStyleHash('sha256-requestScopedHashForTestingOnly=');

        if (function_exists('app')) {
            app()->instance(\App\Http\Security\CspNonceProvider::class, $nonceProvider);
        }

        $middleware = new SecurityHeadersMiddleware();
        $request = new Psr7Request('GET', '/threads/sample');
        $capturedNonce = null;

        $handler = new class ($capturedNonce) implements RequestHandlerInterface {
            public ?string $captured = null;
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                $this->captured = $request->getAttribute('csp_nonce');
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        $csp = $response->getHeaderLine('Content-Security-Policy');

        self::assertSame('testnonce12345', $handler->captured);
        self::assertStringContainsString("'nonce-testnonce12345'", $csp);
        self::assertStringContainsString("'sha256-customHashValueForTestingOnly='", $csp);
        self::assertStringContainsString("'sha256-requestScopedHashForTestingOnly='", $csp);
        self::assertStringNotContainsString('https://cdn.tailwindcss.com', $csp);
    }

    public function testRichContentSanitizerAndLegacyProcessorStripInlineStyles(): void
    {
        $sanitizer = new \App\Infrastructure\Services\Markdown\RichContentSanitizer();
        $sanitized = $sanitizer->sanitize('<p style="color: red; font-size: 20px;">Hello</p>');
        self::assertStringNotContainsString('style=', $sanitized);

        $processor = new \App\Infrastructure\Services\Markdown\Processors\LegacyContentProcessor();
        $aligned = $processor->processAlignments('[center]Centered Text[/center]');
        self::assertStringContainsString('class="text-center"', $aligned);
        self::assertStringNotContainsString('style=', $aligned);
    }
}
