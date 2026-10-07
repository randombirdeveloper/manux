<?php

declare(strict_types=1);

namespace Tests\Integration\GraphQL;

use App\Application\Contracts\GraphQLExecutorInterface;
use Manux\Extension\GraphQLApi\GraphQLController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class GraphQLDepthAndComplexityTest extends TestCase
{
    private GraphQLExecutorInterface $executor;

    protected function setUp(): void
    {
        $this->executor = new class () implements GraphQLExecutorInterface {
            public function execute(string $query, array $variables, ServerRequestInterface $request): array
            {
                return ['status' => 'ok'];
            }
        };
    }

    public function testRejectsQueryExceedingDepthLimit(): void
    {
        $controller = new GraphQLController($this->executor, true);

        $deepQuery = '{ a { b { c { d { e { f { g { h { i { j { k { l { m { n { id } } } } } } } } } } } } } }';
        $request = new Psr7Request('POST', route_path('graphql'), [], (string)json_encode(['query' => $deepQuery]));
        $response = $controller->handle($request);

        self::assertSame(400, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertArrayHasKey('errors', $body);
        self::assertSame(__('errors.query_depth_exceeded'), $body['errors'][0]['message']);
    }

    public function testAcceptsQueryWithinDepthAndComplexityLimits(): void
    {
        $controller = new GraphQLController($this->executor, true);

        $validQuery = '{ thread(id: 1) { id title posts { id content } } }';
        $request = new Psr7Request('POST', route_path('graphql'), [], (string)json_encode(['query' => $validQuery]));
        $response = $controller->handle($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(['status' => 'ok'], $body['data']);
    }

    public function testRejectsQueryExceedingComplexityLimit(): void
    {
        $controller = new GraphQLController($this->executor, true);

        $fields = array_map(fn (int $i): string => "field{$i}", range(1, 120));
        $complexQuery = '{ ' . implode(' ', $fields) . ' }';
        $request = new Psr7Request('POST', route_path('graphql'), [], (string)json_encode(['query' => $complexQuery]));
        $response = $controller->handle($request);

        self::assertSame(400, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertArrayHasKey('errors', $body);
        self::assertSame(__('errors.query_complexity_exceeded'), $body['errors'][0]['message']);
    }
}
