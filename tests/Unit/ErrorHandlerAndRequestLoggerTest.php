<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Exceptions\ExceptionHandler;
use App\Http\Middlewares\RequestLoggerMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Logging\Logger;
use Exception;

class ErrorHandlerAndRequestLoggerTest extends TestCase
{
    public function testRequestLoggerMiddlewareAppendsCorrelationHeader(): void
    {
        $logger = new Logger();
        $middleware = new RequestLoggerMiddleware($logger);

        $req = new Psr7Request('GET', route_path('api.v1.post.threads'));
        $next = fn (Psr7Request $r) => new Psr7Response(200, [], json_encode(['data' => []]));

        $res = $middleware->process($req, $next);

        $this->assertTrue($res->getStatusCode() === 200, 'Middleware should return response with status 200');
        $this->assertTrue(!empty($res->getHeaderLine('X-Correlation-ID')), 'Response must include X-Correlation-ID header');
    }

    public function testExceptionHandlerRfc7807ProblemDetails(): void
    {
        $translator = new Translator();
        $handler = new ExceptionHandler($translator);

        $ex = new Exception('Resource not found', 404);
        $res = $handler->handle($ex);

        $this->assertTrue($res->getStatusCode() === 404, 'Status code should be 404');
        $this->assertTrue($res->getHeaderLine('Content-Type') === 'application/problem+json', 'Content-Type should be application/problem+json');

        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue($body['status'] === 404, 'Body status should match 404');
        $this->assertTrue($body['detail'] === 'Resource not found', 'Body detail should match exception message');
    }
}
