<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\GraphQL\GraphQLController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class GraphQLDisabledFlagTest extends TestCase
{
    public function testDisabledGraphQLReturns410WithProblemDetails(): void
    {
        $controller = new GraphQLController(null, false);
        $request = new Psr7Request('POST', route_path('graphql'), [], (string)json_encode(['query' => '{ threads { id } }']));

        $response = $controller->handle($request);

        self::assertSame(410, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame(410, $body['status'] ?? null);
        self::assertSame('https://tools.ietf.org/html/rfc7807', $body['type'] ?? null);
        self::assertNotEmpty($body['title'] ?? '');
        self::assertNotEmpty($body['detail'] ?? '');
    }
}
