<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use Manux\Extension\GraphQLApi\GraphQLController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class GraphQLDisabledFlagTest extends TestCase
{
    public function testGraphQLUnavailableWithoutExecutor(): void
    {
        Config::set('graphql.enabled', true);
        $controller = new GraphQLController(null);
        $request = new Psr7Request('POST', '/graphql', [], (string)json_encode(['query' => '{ threads { id } }']));

        $response = $controller->handle($request);

        self::assertSame(503, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);
        self::assertArrayHasKey('errors', $body);
    }

    public function testGraphQLRejectsOversizedPayload(): void
    {
        $controller = new GraphQLController(null);
        $largeQuery = '{ ' . str_repeat('threads { id } ', 50000) . ' }';
        $request = new Psr7Request('POST', '/graphql', [], $largeQuery);

        $response = $controller->handle($request);

        self::assertSame(413, $response->getStatusCode());
    }
}
