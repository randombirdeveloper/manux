<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Http\Router;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\SampleRouteState;

final class RouterProblemDetailsAndBindingTest extends TestCase
{
    public function testMethodNotAllowedReturnsProblemDetailsAndAllowHeader(): void
    {
        $router = new Router();
        $router->get('/items/{id}', static fn (Psr7Request $request, int $id): array => ['id' => $id]);

        $response = $router->handle(new Psr7Request('POST', '/items/4'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET', $response->getHeaderLine('Allow'));
        self::assertSame('application/problem+json; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        self::assertSame(405, $payload['status']);
    }

    public function testApiNotFoundReturnsProblemDetails(): void
    {
        $response = (new Router())->handle(new Psr7Request('GET', '/api/v1/missing'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(404, $payload['status']);
        self::assertSame('/api/v1/missing', $payload['instance']);
    }

    public function testInvalidIntegerRouteParameterReturnsBadRequest(): void
    {
        $router = new Router();
        $router->get('/items/{id}', static fn (Psr7Request $request, int $id): array => ['id' => $id]);

        $response = $router->handle(new Psr7Request('GET', '/items/not-an-integer'));

        self::assertSame(400, $response->getStatusCode());
    }

    public function testMissingHandlerParameterReturnsBadRequest(): void
    {
        $router = new Router();
        $router->get('/items/{id}', static fn (Psr7Request $request, int $id, string $slug): array => compact('id', 'slug'));

        $response = $router->handle(new Psr7Request('GET', '/items/12'));

        self::assertSame(400, $response->getStatusCode());
    }

    public function testBackedEnumRouteParameterIsConverted(): void
    {
        $router = new Router();
        $router->get('/states/{state}', static fn (Psr7Request $request, SampleRouteState $state): array => ['state' => $state->value]);

        $response = $router->handle(new Psr7Request('GET', '/states/active'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('active', $payload['state']);
    }
}
