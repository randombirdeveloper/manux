<?php

declare(strict_types=1);

namespace Tests\Integration\Auth;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\PersonalAccessToken;
use App\Core\Container;
use App\Core\Routing\RouteRegistrar;
use App\Database\EntityManager;
use App\Http\Psr7Request;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

class SessionAndPermissionFlowTest extends TestCase
{
    private Router $router;
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['guest_nickname']);

        $this->router = new Router();
        $this->entityManager = new EntityManager();

        $authMock = new class implements PrincipalAuthorizationInterface {
            public function allows(int $userId, string $permission, ?string $scope = null): bool
            {
                if ($userId === 1) {
                    return true;
                }
                if ($userId === 2 && $permission === 'thread.create') {
                    return false;
                }
                return false;
            }

            public function roleId(int $userId): ?int
            {
                return $userId === 1 ? 1 : 2;
            }

            public function roleSlug(int $userId): ?string
            {
                return $userId === 1 ? 'admin' : 'member';
            }
        };

        $container = Container::getInstance();
        $container->instance(PrincipalAuthorizationInterface::class, $authMock);

        $registrar = new RouteRegistrar($this->router, null, $authMock);
        $registrar->registerWebRoutes();

        \App\Core\FileLoader::load('routes.api', ['router' => $this->router]);
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user_id'], $_SESSION['guest_nickname']);
    }

    public function testGuestNicknameApiStoresValidNickname(): void
    {
        $request = new Psr7Request('POST', '/api/v1/auth/guest-nickname', [], (string)json_encode([
            'nickname' => 'GuestExplorer',
        ]));

        $response = $this->router->handle($request);
        $this->assertSame(200, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        $this->assertTrue($payload['success']);
        $nickname = $payload['data']['nickname'] ?? ($payload['nickname'] ?? null);
        $this->assertSame('GuestExplorer', $nickname);
        $this->assertSame('GuestExplorer', (new \App\Auth\GuestIdentityService())->getStoredNickname());
    }

    public function testGuestNicknameApiRejectsInvalidNickname(): void
    {
        $request = new Psr7Request('POST', '/api/v1/auth/guest-nickname', [], (string)json_encode([
            'nickname' => 'a!',
        ]));

        $response = $this->router->handle($request);
        $this->assertSame(422, $response->getStatusCode());
    }

    public function testUnauthenticatedEditRedirectsToLogin(): void
    {
        $request = new Psr7Request('GET', route_path('threads.edit', ['id' => 1]));
        $response = $this->router->handle($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(route_path('login.post'), $response->getHeaderLine('Location'));
    }

    public function testApiCreateThreadWithoutPermissionIsForbidden(): void
    {
        $token = (new PersonalAccessToken($this->entityManager))->issueToken(2, 'integration');
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads'), [], (string)json_encode([
            'category_id' => 1,
            'title' => 'Test title',
            'content' => 'Test content',
        ])))->withHeader('Authorization', 'Bearer ' . $token);

        $response = $this->router->handle($request);
        $this->assertSame(403, $response->getStatusCode());
    }
}
