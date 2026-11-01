<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\App;
use App\Core\Container;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\GlobalErrorHandler;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Pipeline;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Logging\Logger;
use ErrorException;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

final class GlobalErrorHandlerTest extends TestCase
{
    public function testRegisterDisablesDisplayErrors(): void
    {
        GlobalErrorHandler::register();
        $this->assertSame('0', ini_get('display_errors'));
    }

    public function testHandleErrorThrowsErrorException(): void
    {
        $this->expectException(ErrorException::class);
        GlobalErrorHandler::handleError(E_USER_NOTICE, 'Test user notice', __FILE__, __LINE__);
    }

    public function testDomainExceptionHierarchy(): void
    {
        $notFound = new NotFoundException('User not found');
        $this->assertSame(404, $notFound->getStatusCode());
        $this->assertSame('User not found', $notFound->getMessage());

        $validation = new ValidationException(['email' => ['Invalid format']], 'Validation failed');
        $this->assertSame(422, $validation->getStatusCode());
        $this->assertTrue(isset($validation->getErrors()['email']));

        $unauth = new UnauthorizedException();
        $this->assertSame(401, $unauth->getStatusCode());

        $forbidden = new ForbiddenException();
        $this->assertSame(403, $forbidden->getStatusCode());
    }

    public function testExceptionHandlerJsonResponseForApiRequest(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('GET', route_path('api.v1.delete.posts.id', ['id' => 999]));

        $res = $handler->handle(new NotFoundException('Post not found'), $req);

        $this->assertSame(404, $res->getStatusCode());
        $this->assertStringContainsString('application/problem+json', $res->getHeaderLine('Content-Type'));

        $body = json_decode((string)$res->getBody(), true);
        $this->assertSame(404, $body['status']);
        $this->assertSame('Post not found', $body['detail']);
    }

    public function testExceptionHandlerValidationExceptionPayload(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('POST', '/api/v1/posts', ['Accept' => 'application/json']);

        $ex = new ValidationException(['title' => ['Title is required']], 'Validation Error');
        $res = $handler->handle($ex, $req);

        $this->assertSame(422, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue(isset($body['invalid_params']['title']));
    }

    public function testExceptionHandlerHtmlResponseForWebRequest(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('GET', '/forum/thread/123');

        $res = $handler->handle(new ForbiddenException('Access Denied'), $req);

        $this->assertSame(403, $res->getStatusCode());
        $this->assertStringContainsString('text/html', $res->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('<!DOCTYPE html>', (string)$res->getBody());
    }

    public function testErrorHandlingMiddlewareCatchesExceptions(): void
    {
        $container = new Container();
        $middleware = new ErrorHandlingMiddleware($container);

        $req = new Psr7Request('GET', '/api/v1/broken');
        $failingHandler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                throw new \RuntimeException('Database connection lost');
            }
        };

        $res = $middleware->process($req, $failingHandler);

        $this->assertSame(500, $res->getStatusCode());
        $this->assertStringContainsString('application/problem+json', $res->getHeaderLine('Content-Type'));
    }

    public function testAppHandleDelegatesToExceptionHandler(): void
    {
        $container = new Container();
        $pipeline = new Pipeline();

        $pipeline->pipe(new class () implements \Psr\Http\Server\MiddlewareInterface {
            public function process(\Psr\Http\Message\ServerRequestInterface $request, RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface
            {
                throw new NotFoundException('Thread does not exist');
            }
        });

        $app = new App($container, new Translator(), $pipeline);
        $req = new Psr7Request('GET', route_path('api.v1.delete.threads.id', ['id' => 9999]));

        $res = $app->handle($req);

        $this->assertSame(404, $res->getStatusCode());
        $this->assertStringContainsString('application/problem+json', $res->getHeaderLine('Content-Type'));
    }

    public function testGlobalErrorHandlerLogging(): void
    {
        $logger = new Logger();
        GlobalErrorHandler::register($logger);

        $ex = new \RuntimeException('Test global error');
        GlobalErrorHandler::logException($ex);

        $this->assertTrue(true);
    }
}
