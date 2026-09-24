<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseUserBlockRepository;
use App\Plugins\UserBlockPlugin\Controllers\UserBlockApiController;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use App\Plugins\UserBlockPlugin\UserBlockPlugin;
use App\Plugins\UserBlockPlugin\UserBlockPluginServiceProvider;
use PHPUnit\Framework\TestCase;

final class UserBlockApiTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private UserBlockManager $manager;
    private UserBlockApiController $controller;
    private int $user1Id;
    private int $user2Id;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $user1 = new User();
        $user1->username = 'blocker_user';
        $user1->email = 'blocker@example.com';
        $user1->password_hash = password_hash('Pass12345!', PASSWORD_BCRYPT);
        $user1->reputation = 10;
        $user1->role_id = 2;
        $user1->is_active = true;
        $user1->created_at = date('Y-m-d H:i:s');
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'blocked_user';
        $user2->email = 'blocked@example.com';
        $user2->password_hash = password_hash('Pass12345!', PASSWORD_BCRYPT);
        $user2->reputation = 10;
        $user2->role_id = 2;
        $user2->is_active = true;
        $user2->created_at = date('Y-m-d H:i:s');
        $this->em->persist($user2);

        $this->em->flush();

        $this->user1Id = (int)$user1->id;
        $this->user2Id = (int)$user2->id;

        $repo = new DatabaseUserBlockRepository($this->em);
        $this->manager = new UserBlockManager($repo);
        $this->controller = new UserBlockApiController($this->manager);

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testRoutesAreDefinedInProvider(): void
    {
        $provider = new UserBlockPluginServiceProvider();
        $routes = $provider->routes();

        $this->assertNotEmpty($routes);

        $routeNames = array_map(static fn ($r) => is_array($r) ? $r['name'] : $r->getName(), $routes);

        $this->assertContains('api.v1.get.user_blocks', $routeNames);
        $this->assertContains('api.v1.post.user_blocks', $routeNames);
        $this->assertContains('api.v1.delete.user_blocks.id', $routeNames);
        $this->assertContains('admin.blocks.settings', $routeNames);
        $this->assertContains('admin.blocks.settings.update', $routeNames);
    }

    public function testPluginRegistersUserBlocksRoutesOnRouter(): void
    {
        $container = new Container();
        $router = new Router($container);
        $container->instance(Router::class, $router);
        $plugin = new UserBlockPlugin();
        $plugin->register($container);
        $plugin->boot($container);

        $routes = $router->getRoutes();
        $paths = [];
        foreach ($routes as $route) {
            $paths[] = $route['method'] . ' ' . $route['path'];
        }

        $this->assertContains('GET /api/v1/user-blocks', $paths);
        $this->assertContains('POST /api/v1/user-blocks', $paths);
        $this->assertContains('DELETE /api/v1/user-blocks/{id}', $paths);
    }

    public function testListReturnsEmptyArrayWhenUnauthenticated(): void
    {
        $req = new Psr7Request('GET', '/api/v1/user-blocks');
        $res = $this->controller->list($req);

        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame([], $body['data']);
    }

    public function testListReturnsBlockedUserIdsForAuthenticatedUser(): void
    {
        $_SESSION['user_id'] = $this->user1Id;
        $_SESSION['role_id'] = 2;

        $req = new Psr7Request('GET', '/api/v1/user-blocks');
        $res = $this->controller->list($req);

        $this->assertSame(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame([], $body['data']);

        $this->manager->blockUser($this->user1Id, $this->user2Id);

        $resAfter = $this->controller->list($req);
        $this->assertSame(200, $resAfter->getStatusCode());
        $bodyAfter = json_decode((string)$resAfter->getBody(), true);
        $this->assertTrue($bodyAfter['success']);
        $this->assertIsArray($bodyAfter['data']);
        $this->assertSame([$this->user2Id], $bodyAfter['data']);
    }

    public function testBlockRequiresAuthentication(): void
    {
        $req = (new Psr7Request('POST', '/api/v1/user-blocks'))
            ->withParsedBody(['user_id' => $this->user2Id]);

        $res = $this->controller->block($req);
        $this->assertSame(401, $res->getStatusCode());
    }

    public function testBlockValidatesUserId(): void
    {
        $_SESSION['user_id'] = $this->user1Id;
        $_SESSION['role_id'] = 2;

        $req = (new Psr7Request('POST', '/api/v1/user-blocks'))
            ->withParsedBody(['user_id' => 0]);

        $res = $this->controller->block($req);
        $this->assertSame(422, $res->getStatusCode());
    }

    public function testCannotBlockSelf(): void
    {
        $_SESSION['user_id'] = $this->user1Id;
        $_SESSION['role_id'] = 2;

        $req = (new Psr7Request('POST', '/api/v1/user-blocks'))
            ->withParsedBody(['user_id' => $this->user1Id]);

        $res = $this->controller->block($req);
        $this->assertSame(422, $res->getStatusCode());
    }

    public function testSuccessfulBlockAndUnblockLifecycle(): void
    {
        $_SESSION['user_id'] = $this->user1Id;
        $_SESSION['role_id'] = 2;

        $blockReq = (new Psr7Request('POST', '/api/v1/user-blocks'))
            ->withParsedBody(['user_id' => $this->user2Id]);

        $blockRes = $this->controller->block($blockReq);
        $this->assertSame(200, $blockRes->getStatusCode());
        $blockBody = json_decode((string)$blockRes->getBody(), true);
        $this->assertTrue($blockBody['success']);
        $this->assertSame($this->user2Id, $blockBody['data']['blocked_id']);

        $this->assertTrue($this->manager->isBlocked($this->user1Id, $this->user2Id));

        $unblockReq = new Psr7Request('DELETE', '/api/v1/user-blocks/' . $this->user2Id);
        $unblockRes = $this->controller->unblock($unblockReq, $this->user2Id);
        $this->assertSame(200, $unblockRes->getStatusCode());
        $unblockBody = json_decode((string)$unblockRes->getBody(), true);
        $this->assertTrue($unblockBody['success']);

        $this->assertFalse($this->manager->isBlocked($this->user1Id, $this->user2Id));

        $unblockAgain = $this->controller->unblock($unblockReq, $this->user2Id);
        $this->assertSame(404, $unblockAgain->getStatusCode());
    }
}
