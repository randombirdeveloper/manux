<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middlewares;

use App\Http\Middlewares\SignedUrlMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Storage\ImageProcessor;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SignedUrlMiddlewareTest extends TestCase
{
    private SignedUrlMiddleware $middleware;

    protected function setUp(): void
    {
        unset($_ENV['APP_KEY']);
        putenv('APP_KEY');
        $_ENV['JWT_SECRET'] = 'test-secret-key-1234567890123456';
        putenv('JWT_SECRET=test-secret-key-1234567890123456');
        $this->middleware = new SignedUrlMiddleware();
    }

    public function testValidSignedUrlPassesToDownstreamHandler(): void
    {
        $signedUrl = ImageProcessor::generateSignedUrl('/attachments/private/document.pdf', 3600, 'test-secret-key-1234567890123456');
        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $queryParams);

        $request = (new Psr7Request('GET', '/attachments/private/document.pdf'))
            ->withQueryParams($queryParams);

        $handler = new class () implements RequestHandlerInterface {
            public bool $executed = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->executed = true;
                return new Psr7Response(200, ['Content-Type' => 'application/pdf'], 'pdf_binary_content');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertTrue($handler->executed);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testExpiredSignedUrlReturns403Forbidden(): void
    {
        $signedUrl = ImageProcessor::generateSignedUrl('/attachments/private/document.pdf', -60, 'test-secret-key-1234567890123456');
        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $queryParams);

        $request = (new Psr7Request('GET', '/attachments/private/document.pdf'))
            ->withQueryParams($queryParams);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'should_not_be_reached');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testTamperedPathReturns403Forbidden(): void
    {
        $signedUrl = ImageProcessor::generateSignedUrl('/attachments/private/document.pdf', 3600, 'test-secret-key-1234567890123456');
        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $queryParams);

        $request = (new Psr7Request('GET', '/attachments/private/another_secret.pdf'))
            ->withQueryParams($queryParams);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'should_not_be_reached');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testCorruptedSignatureReturns403Forbidden(): void
    {
        $signedUrl = ImageProcessor::generateSignedUrl('/attachments/private/document.pdf', 3600, 'test-secret-key-1234567890123456');
        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $queryParams);
        $queryParams['signature'] = 'corrupted_fake_signature';

        $request = (new Psr7Request('GET', '/attachments/private/document.pdf'))
            ->withQueryParams($queryParams);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'should_not_be_reached');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertSame(403, $response->getStatusCode());
    }

    public function testMissingQueryParamsReturns403Forbidden(): void
    {
        $request = new Psr7Request('GET', '/attachments/private/document.pdf');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'should_not_be_reached');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertSame(403, $response->getStatusCode());
    }
}
