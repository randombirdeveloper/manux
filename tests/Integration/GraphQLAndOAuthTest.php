<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Application\Data\HttpResponse;
use App\Auth\OAuth\OAuthProvider;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\OAuthAuthenticationException;
use Manux\Extension\GraphQLApi\GraphQLController;
use App\Http\Psr7Request;
use Tests\Fixtures\HttpClientFake;
use App\Application\Contracts\GraphQLExecutorInterface;
use Psr\Http\Message\ServerRequestInterface;

class GraphQLAndOAuthTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public function testGraphQLPostsAndThreadsQuery(): void
    {
        $executor = new class () implements GraphQLExecutorInterface {
            public function execute(string $query, array $variables, ServerRequestInterface $request): array
            {
                return ['threads' => [['id' => 1]], 'posts' => [['id' => 2]]];
            }
        };
        $controller = new GraphQLController($executor, true);

        $req = new Psr7Request('POST', route_path('graphql'), [], json_encode([
            'query' => '{ threads { id title } posts { id content } }',
        ]));
        $res = $controller->handle($req);

        $this->assertTrue($res->getStatusCode() === 200, 'GraphQL response code 200');
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue(count($body['data']['threads']) === 1, 'Should contain 1 thread');
        $this->assertTrue(count($body['data']['posts']) === 1, 'Should contain 1 post');
    }

    public function testGraphQLIsExplicitlyDisabledByDefault(): void
    {
        $controller = new GraphQLController();
        $request = new Psr7Request('POST', route_path('graphql'), [], json_encode(['query' => '{ threads { id } }']));

        self::assertSame(410, $controller->handle($request)->getStatusCode());
    }

    public function testOAuthProviderFlow(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(200, (string)json_encode(['access_token' => 'mock_token_123'])),
            new HttpResponse(200, (string)json_encode(['id' => '12345', 'email' => 'user@example.test', 'login' => 'testuser'])),
        ]);
        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $url = $oauth->getAuthorizationUrl('state_test');
        $this->assertTrue(str_contains($url, 'client_id=client_123'), 'Auth URL should contain client_id');
        $this->assertTrue(str_contains($url, 'state=state_test'), 'Auth URL should contain state');

        $user = $oauth->fetchUserFromCode('code_789');
        $this->assertSame('user@example.test', $user['email']);
        $this->assertSame('12345', $user['id']);
        $this->assertSame('testuser', $user['username']);
    }

    public function testOAuthProviderFailsExplicitlyOnInvalidToken(): void
    {
        $client = new HttpClientFake([
            new HttpResponse(401, (string)json_encode(['error' => 'bad_verification_code'])),
        ]);
        $oauth = new OAuthProvider([
            'client_id' => 'client_123',
            'client_secret' => 'secret_456',
            'redirect_uri' => 'http://localhost/callback',
        ], $client);

        $this->expectException(OAuthAuthenticationException::class);
        $oauth->fetchUserFromCode('invalid_code');
    }
}
