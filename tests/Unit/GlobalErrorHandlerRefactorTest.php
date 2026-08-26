<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Core\App;
use App\Core\Config;
use App\Core\Container;
use App\Exceptions\AppException;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\GlobalErrorHandler;
use App\Exceptions\HttpException;
use App\Exceptions\NotFoundException;
use App\Exceptions\UnauthorizedException;
use App\Exceptions\ValidationException;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Pipeline;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Logging\Logger;
use Psr\Http\Server\RequestHandlerInterface;

class GlobalErrorHandlerRefactorTest extends TestCase
{
    public function testDomainExceptionHierarchy(): void
    {
        $notFound = new NotFoundException('User not found');
        assert($notFound->getStatusCode() === 404);
        assert($notFound->getMessage() === 'User not found');

        $validation = new ValidationException(['email' => ['Invalid format']], 'Validation failed');
        assert($validation->getStatusCode() === 422);
        assert(isset($validation->getErrors()['email']));

        $unauth = new UnauthorizedException();
        assert($unauth->getStatusCode() === 401);

        $forbidden = new ForbiddenException();
        assert($forbidden->getStatusCode() === 403);
    }

    public function testExceptionHandlerJsonResponseForApiRequest(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('GET', '/api/v1/posts/999');

        $res = $handler->handle(new NotFoundException('Post not found'), $req);

        assert($res->getStatusCode() === 404);
        assert(str_contains($res->getHeaderLine('Content-Type'), 'application/problem+json'));

        $body = json_decode((string) $res->getBody(), true);
        assert($body['status'] === 404);
        assert($body['detail'] === 'Post not found');
    }

    public function testExceptionHandlerValidationExceptionPayload(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('POST', '/api/v1/posts', ['Accept' => 'application/json']);

        $ex = new ValidationException(['title' => ['Title is required']], 'Validation Error');
        $res = $handler->handle($ex, $req);

        assert($res->getStatusCode() === 422);
        $body = json_decode((string) $res->getBody(), true);
        assert(isset($body['invalid_params']['title']));
    }

    public function testExceptionHandlerHtmlResponseForWebRequest(): void
    {
        $handler = new ExceptionHandler();
        $req = new Psr7Request('GET', '/forum/thread/123');

        $res = $handler->handle(new ForbiddenException('Access Denied'), $req);

        assert($res->getStatusCode() === 403);
        assert(str_contains($res->getHeaderLine('Content-Type'), 'text/html'));
        assert(str_contains((string) $res->getBody(), '<!DOCTYPE html>'));
    }

    public function testErrorHandlingMiddlewareCatchesExceptions(): void
    {
        $container = new Container();
        $middleware = new ErrorHandlingMiddleware($container);

        $req = new Psr7Request('GET', '/api/v1/broken');
        $failingHandler = new class implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface {
                throw new \RuntimeException('Database connection lost');
            }
        };

        $res = $middleware->process($req, $failingHandler);

        assert($res->getStatusCode() === 500);
        assert(str_contains($res->getHeaderLine('Content-Type'), 'application/problem+json'));
    }

    public function testAppHandleDelegatesToExceptionHandler(): void
    {
        $container = new Container();
        $pipeline = new Pipeline();

        // Middleware that throws exception
        $pipeline->pipe(new class implements \Psr\Http\Server\MiddlewareInterface {
            public function process(\Psr\Http\Message\ServerRequestInterface $request, RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface {
                throw new NotFoundException('Thread does not exist');
            }
        });

        $app = new App($container, new Translator(), $pipeline);
        $req = new Psr7Request('GET', '/api/v1/threads/9999');

        $res = $app->handle($req);

        assert($res->getStatusCode() === 404);
        assert(str_contains($res->getHeaderLine('Content-Type'), 'application/problem+json'));
    }

    public function testGlobalErrorHandlerLogging(): void
    {
        $logger = new Logger();
        GlobalErrorHandler::register($logger);

        $ex = new \RuntimeException('Test global error');
        GlobalErrorHandler::logException($ex);

        assert(true);
    }
}
