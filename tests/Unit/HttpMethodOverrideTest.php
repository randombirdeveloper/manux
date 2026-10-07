<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class HttpMethodOverrideTest extends TestCase
{
    public function testPostFormCanExplicitlyOverrideToDelete(): void
    {
        $router = new Router();
        $router->delete('/resource/42', static fn (): Psr7Response => new Psr7Response(204));
        $request = (new Psr7Request('POST', '/resource/42'))->withParsedBody(['_method' => 'DELETE']);

        $response = $router->handle($request);

        self::assertSame(204, $response->getStatusCode());
    }

    public function testUnsupportedOverrideDoesNotChangeRequestMethod(): void
    {
        $router = new Router();
        $router->post('/resource/42', static fn (): Psr7Response => new Psr7Response(202));
        $request = (new Psr7Request('POST', '/resource/42'))->withParsedBody(['_method' => 'TRACE']);

        $response = $router->handle($request);

        self::assertSame(202, $response->getStatusCode());
    }
}
