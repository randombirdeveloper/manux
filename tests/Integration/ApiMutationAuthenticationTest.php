<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\PersonalAccessToken;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

class ApiMutationAuthenticationTest extends TestCase
{
    private Router $router;
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        $app = \App\Core\FileLoader::load('bootstrap.app');
        $this->router = $app->getRouter();
        $this->entityManager = new EntityManager();
    }

    public function testMutationWithoutBearerIsRejected(): void
    {
        $request = new Psr7Request('POST', route_path('api.v1.post.threads'), [], (string)json_encode([
            'category_id' => 1,
            'title' => 'Unauthorized thread',
            'content' => 'Unauthorized thread content',
        ]));

        $response = $this->router->handle($request);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testActorComesFromVerifiedToken(): void
    {
        $category = $this->entityManager->findOneBy(Category::class, ['slug' => 'general-discussion']);
        $token = (new PersonalAccessToken($this->entityManager))->issueToken(1, 'integration');
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads'), [], (string)json_encode([
            'category_id' => $category?->id,
            'user_id' => 999,
            'title' => 'Authenticated actor thread',
            'content' => 'Authenticated actor thread content',
        ])))->withHeader('Authorization', 'Bearer ' . $token);

        $response = $this->router->handle($request);
        $payload = json_decode((string)$response->getBody(), true);
        $threadId = (int)($payload['data']['data']['id'] ?? $payload['data']['id'] ?? 0);
        $thread = $this->entityManager->find(Thread::class, $threadId);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(1, $thread?->user_id);
    }

    public function testEveryNonPublicMutationUsesApiAuthentication(): void
    {
        $publicMutations = [
            route_path('api.v1.post.auth.register'),
            route_path('api.v1.post.auth.login'),
            route_path('api.v1.post.auth.forgot.password'),
            route_path('api.v1.post.auth.reset.password'),
            '/api/v1/auth/guest-nickname',
            '/api/v1/telemetry/web-vitals',
            '/api/v1/maintenance/bypass',
            route_path('api.v1.post.feed.events'),
            '/api/v1/auth/passkey/login/options',
            '/api/v1/auth/passkey/login/verify',
            '/api/v1/webhooks/inbound-reply',
        ];

        foreach ($this->router->registeredRoutes() as $route) {
            if (!str_starts_with($route['path'], '/api/') || !in_array($route['method'], ['POST', 'PUT', 'PATCH', 'DELETE'], true) || in_array($route['path'], $publicMutations, true)) {
                continue;
            }

            $this->assertContains(ApiAuthMiddleware::class, $route['middlewares'], $route['method'] . ' ' . $route['path']);
        }
    }
}
