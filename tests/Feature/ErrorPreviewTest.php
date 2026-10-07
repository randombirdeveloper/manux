<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Web\ErrorPreviewWebController;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class ErrorPreviewTest extends TestCase
{
    private ErrorPreviewWebController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new ErrorPreviewWebController();
    }

    public function testShow500ThrowsRuntimeExceptionByDefault(): void
    {
        $this->expectException(RuntimeException::class);
        $request = new Psr7Request('GET', 'http://localhost/test/500');
        $this->controller->show500($request);
    }

    public function testShow500DirectParamRenders500HtmlResponse(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/test/500'))
            ->withQueryParams(['direct' => '1']);

        $response = $this->controller->show500($request);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('500', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
        self::assertStringContainsString('error-card-container', $body);
    }

    public function testErrorHandlingMiddlewareCatches500AndRendersErrorPage(): void
    {
        $middleware = new ErrorHandlingMiddleware();
        $request = new Psr7Request('GET', 'http://localhost/test/500');

        $controller = $this->controller;
        $handler = new class ($controller) implements RequestHandlerInterface {
            public function __construct(private readonly ErrorPreviewWebController $controller)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                if ($request instanceof Psr7Request) {
                    return $this->controller->show500($request);
                }
                throw new RuntimeException('Unhandled request');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('500', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
    }

    public function testShow404ThrowsNotFoundExceptionByDefault(): void
    {
        $this->expectException(\App\Exceptions\NotFoundException::class);
        $request = new Psr7Request('GET', 'http://localhost/test/404');
        $this->controller->show404($request);
    }

    public function testShow404DirectParamRenders404HtmlResponse(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/test/404'))
            ->withQueryParams(['direct' => '1']);

        $response = $this->controller->show404($request);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('404', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
        self::assertStringContainsString('notfound-search-form', $body);
        self::assertStringContainsString('notfound-nav-grid', $body);
    }

    public function testShow403ThrowsForbiddenExceptionByDefault(): void
    {
        $this->expectException(\App\Exceptions\ForbiddenException::class);
        $request = new Psr7Request('GET', 'http://localhost/test/403');
        $this->controller->show403($request);
    }

    public function testShow403DirectParamRenders403HtmlResponse(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/test/403'))
            ->withQueryParams(['direct' => '1']);

        $response = $this->controller->show403($request);

        self::assertSame(403, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('403', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
        self::assertStringContainsString('error-card-container', $body);
    }

    public function testErrorHandlingMiddlewareCatches404AndRendersErrorPage(): void
    {
        $middleware = new ErrorHandlingMiddleware();
        $request = new Psr7Request('GET', 'http://localhost/test/404');

        $controller = $this->controller;
        $handler = new class ($controller) implements RequestHandlerInterface {
            public function __construct(private readonly ErrorPreviewWebController $controller)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                if ($request instanceof Psr7Request) {
                    return $this->controller->show404($request);
                }
                throw new RuntimeException('Unhandled request');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('404', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
    }

    public function testErrorHandlingMiddlewareCatches403AndRendersErrorPage(): void
    {
        $middleware = new ErrorHandlingMiddleware();
        $request = new Psr7Request('GET', 'http://localhost/test/403');

        $controller = $this->controller;
        $handler = new class ($controller) implements RequestHandlerInterface {
            public function __construct(private readonly ErrorPreviewWebController $controller)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                if ($request instanceof Psr7Request) {
                    return $this->controller->show403($request);
                }
                throw new RuntimeException('Unhandled request');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(403, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        self::assertStringContainsString('403', $body);
        self::assertStringContainsString('error-page-wrapper', $body);
    }

    public function testTestRoutesExcludedInProductionEnvironment(): void
    {
        $previousEnv = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = 'production';
        putenv('APP_ENV=production');

        $router = new \App\Http\Router();
        \App\Core\FileLoader::load('routes/web.php', ['router' => $router]);

        $response500 = $router->handle(new Psr7Request('GET', 'http://localhost/test/500'));
        self::assertSame(404, $response500->getStatusCode());

        $responseDash500 = $router->handle(new Psr7Request('GET', 'http://localhost/test-500'));
        self::assertSame(404, $responseDash500->getStatusCode());

        $response404 = $router->handle(new Psr7Request('GET', 'http://localhost/test/404'));
        self::assertSame(404, $response404->getStatusCode());

        $responseDash404 = $router->handle(new Psr7Request('GET', 'http://localhost/test-404'));
        self::assertSame(404, $responseDash404->getStatusCode());

        $response403 = $router->handle(new Psr7Request('GET', 'http://localhost/test/403'));
        self::assertSame(404, $response403->getStatusCode());

        $responseDash403 = $router->handle(new Psr7Request('GET', 'http://localhost/test-403'));
        self::assertSame(404, $responseDash403->getStatusCode());

        if ($previousEnv !== null) {
            $_ENV['APP_ENV'] = $previousEnv;
            putenv('APP_ENV=' . $previousEnv);
        }
    }
}
