<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Adapters\Routing\RoutePolicyCompiler;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RequestPrincipal;
use App\Core\Container;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationDatabase;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\PermissionMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Routing\RouteHandlerInvoker;
use App\Http\Routing\RoutePolicyPipeline;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Tenancy\TenantIdentity;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class SystemWideAuthorizationHardeningTest extends TestCase
{
    private ?Container $originalContainer = null;
    private Connection $connection;
    private EntityManager $em;
    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalContainer = Container::getInstance();
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager($this->connection);
    }

    protected function tearDown(): void
    {
        if ($this->originalContainer !== null) {
            Container::setInstance($this->originalContainer);
        }
        parent::tearDown();
    }

    private function createHandler(?callable $callback = null): RequestHandlerInterface
    {
        return new class ($callback) implements RequestHandlerInterface {
            public function __construct(private readonly mixed $cb)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                if (is_callable($this->cb)) {
                    return ($this->cb)($request);
                }
                return new Psr7Response(200);
            }
        };
    }

    public function testRoutePolicyCompilerEnforcesStrictMiddlewareOrdering(): void
    {
        $compiler = new RoutePolicyCompiler();
        $definition = [
            'name' => 'admin.settings.general',
            'scope' => 'web',
            'authentication' => 'admin',
            'tenant' => 'required',
            'permission' => 'settings.view',
            'csrf' => 'enabled',
            'rateLimitProfile' => 'admin',
        ];

        $middlewares = $compiler->compile($definition, ['App\\Http\\Middlewares\\MaintenanceMiddleware']);
        self::assertNotEmpty($middlewares);
        self::assertSame(AdminAuthMiddleware::class, $middlewares[0]);
        self::assertSame(TenantContextMiddleware::class, $middlewares[1]);
        self::assertSame('permission:settings.view', $middlewares[2]);
        self::assertSame(CsrfMiddleware::class, $middlewares[3]);
        self::assertSame(RateLimiterMiddleware::class, $middlewares[4]);
        self::assertSame('App\\Http\\Middlewares\\MaintenanceMiddleware', $middlewares[5]);
    }

    public function testRoutePolicyCompilerFailsClosedOnUnknownAuthPolicy(): void
    {
        $compiler = new RoutePolicyCompiler();
        $this->expectException(\InvalidArgumentException::class);
        $compiler->compile(['authentication' => 'non_existent_auth_mode']);
    }

    public function testRoutePolicyPipelineFailsClosedOnUnresolvableMiddleware(): void
    {
        $container = Container::getInstance() ?? new Container();
        $invoker = new RouteHandlerInvoker($container, new \App\Http\Routing\RouteParameterBinder($container));
        $pipeline = new RoutePolicyPipeline($container, $invoker);

        $route = [
            'middlewares' => ['NonExistent\\Middleware\\Class'],
            'handler' => fn () => new Psr7Response(200),
        ];

        $request = new Psr7Request('GET', '/test');
        $this->expectException(\RuntimeException::class);
        $pipeline->dispatch($route, $request);
    }

    public function testPermissionMiddlewareDeniesAnonymousUser(): void
    {
        $middleware = new PermissionMiddleware('settings.view');
        $handler = $this->createHandler();

        $apiRequest = new Psr7Request('GET', '/api/v1/settings', ['Accept' => 'application/json']);
        $response = $middleware->process($apiRequest, $handler);
        self::assertSame(401, $response->getStatusCode());

        $webRequest = new Psr7Request('GET', '/settings');
        $webResponse = $middleware->process($webRequest, $handler);
        self::assertSame(302, $webResponse->getStatusCode());
    }

    public function testPermissionMiddlewareEnforcesGranularPermissionAndSetsGrantedAttribute(): void
    {
        $auth = new PrincipalAuthorizationFake([10 => 4], [10 => ['settings.view']]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $middleware = new PermissionMiddleware('settings.view');
        $request = (new Psr7Request('GET', '/api/v1/settings', ['Accept' => 'application/json']))
            ->withAttribute('auth_user_id', 10)
            ->withAttribute('tenant_id', '1');

        $executed = false;
        $handler = $this->createHandler(function ($req) use (&$executed) {
            $executed = true;
            self::assertSame('settings.view', $req->getAttribute('granted_permission'));
            return new Psr7Response(200);
        });

        $response = $middleware->process($request, $handler);
        self::assertTrue($executed);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testAdminAccessAloneDoesNotGrantGranularPermissions(): void
    {
        $auth = new PrincipalAuthorizationFake([15 => 1], [15 => ['system.admin_access']]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $middleware = new PermissionMiddleware('settings.edit');
        $request = (new Psr7Request('POST', '/api/v1/settings', ['Accept' => 'application/json']))
            ->withAttribute('auth_user_id', 15)
            ->withAttribute('tenant_id', '1');

        $response = $middleware->process($request, $this->createHandler());
        self::assertSame(403, $response->getStatusCode());
    }

    public function testRootCannotBypassPersonalAccessTokenScopes(): void
    {
        $auth = new PrincipalAuthorizationFake([1 => 1], [1 => ['*']]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $principal = new RequestPrincipal(
            userId: 1,
            authMethod: 'pat',
            tenant: new TenantIdentity(1, 'default', 'Default', true, true),
            roleId: 1,
            isRoot: true,
            isGuest: false,
            tokenScopes: ['threads:read'],
            tokenId: 99
        );

        $middleware = new PermissionMiddleware('threads:write');
        $request = (new Psr7Request('POST', '/api/v1/threads', ['Accept' => 'application/json']))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('principal', $principal)
            ->withAttribute('auth_token_scopes', ['threads:read']);

        $response = $middleware->process($request, $this->createHandler());
        self::assertSame(403, $response->getStatusCode());
    }

    public function testTenantIsolationRejectsUserWithoutActiveMembershipInTargetTenant(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('tenants', ['id' => 1, 'slug' => 'tenant-a', 'name' => 'Tenant A', 'status' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('tenants', ['id' => 2, 'slug' => 'tenant-b', 'name' => 'Tenant B', 'status' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 55, 'username' => 'tenant_a_user', 'email' => 'a@test.local', 'password_hash' => 'hash', 'role_id' => 4, 'status' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('tenant_memberships', ['user_id' => 55, 'tenant_id' => 1, 'role_id' => 4, 'status' => 1, 'created_at' => $now], ['user_id', 'tenant_id']);

        $permissions = app(\App\Auth\Contracts\PermissionCheckerInterface::class);
        $authorization = new EntityManagerPrincipalAuthorization($this->em, $permissions);
        self::assertSame(4, $authorization->roleId(55, 1));
        self::assertNull($authorization->roleId(55, 2));
        self::assertFalse($authorization->allows(55, 'thread.create', 2));
    }

    public function testBannedAndSuspendedUsersAreDeniedAuthorization(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('tenants', ['id' => 1, 'slug' => 'default', 'name' => 'Default', 'status' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 60, 'username' => 'banned_user', 'email' => 'banned@test.local', 'password_hash' => 'hash', 'role_id' => 4, 'status' => 3, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('tenant_memberships', ['user_id' => 60, 'tenant_id' => 1, 'role_id' => 4, 'status' => 1, 'created_at' => $now], ['user_id', 'tenant_id']);
        $this->em->tableUpsert('users', ['id' => 61, 'username' => 'suspended_user', 'email' => 'susp@test.local', 'password_hash' => 'hash', 'role_id' => 4, 'status' => 2, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('tenant_memberships', ['user_id' => 61, 'tenant_id' => 1, 'role_id' => 4, 'status' => 1, 'created_at' => $now], ['user_id', 'tenant_id']);

        $permissions = app(\App\Auth\Contracts\PermissionCheckerInterface::class);
        $authorization = new EntityManagerPrincipalAuthorization($this->em, $permissions);
        self::assertFalse($authorization->allows(60, 'thread.create', 1));
        self::assertFalse($authorization->allows(61, 'thread.create', 1));
    }

    public function testApplicationLayerSecondLineOfDefenseForThreadMutations(): void
    {
        $auth = new PrincipalAuthorizationFake(
            [100 => 4, 101 => 4, 102 => 2],
            [100 => ['thread.edit', 'thread.delete'], 101 => ['thread.edit', 'thread.delete'], 102 => ['thread.edit_any', 'thread.delete_any']]
        );

        $thread = new Thread();
        $thread->id = 500;
        $thread->user_id = 100;
        $thread->category_id = 1;
        $thread->title = 'Original Title';
        $thread->content = 'Original Content';
        $thread->slug = 'original-title';

        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->willReturn($thread);

        $updateHandler = new UpdateThreadHandler(threads: $threadRepo, authorization: $auth);
        $command = new UpdateThreadCommand(500, 100, 1, 'New Title', 'New Content', null, false, false);
        $res = $updateHandler->handle($command);
        self::assertSame('New Title', $res->title);

        $this->expectException(ForbiddenException::class);
        $unauthorizedCommand = new UpdateThreadCommand(500, 101, 1, 'Hacked Title', 'Hacked Content', null, false, false);
        $updateHandler->handle($unauthorizedCommand);
    }

    public function testModeratorCanUpdateOthersThreadViaGranularPermission(): void
    {
        $auth = new PrincipalAuthorizationFake([102 => 2], [102 => ['thread.edit_any']]);

        $thread = new Thread();
        $thread->id = 501;
        $thread->user_id = 100;
        $thread->category_id = 1;
        $thread->title = 'Original Title';
        $thread->content = 'Original Content';
        $thread->slug = 'original-title';

        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->willReturn($thread);

        $updateHandler = new UpdateThreadHandler(threads: $threadRepo, authorization: $auth);
        $command = new UpdateThreadCommand(501, 102, 1, 'Moderated Title', 'Moderated Content', null, false, false);
        $res = $updateHandler->handle($command);
        self::assertSame('Moderated Title', $res->title);
    }

    public function testMigration173AddsTenantIdAndUpsertsPermissions(): void
    {
        $migrationFile = \App\Core\Path::database('migrations/173_system_wide_authorization_hardening.php');
        self::assertFileExists($migrationFile);

        $migration = \App\Core\ConfigLoader::loadFile($migrationFile);
        self::assertInstanceOf(\App\Database\Migration::class, $migration);

        $migrationDb = new MigrationDatabase($this->connection->getPdo());
        $migration->up($migrationDb);
        $migration->up($migrationDb);

        $driver = $this->connection->getPdo()->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $columns = $this->connection->getPdo()->query("PRAGMA table_info(personal_access_tokens)")->fetchAll(\PDO::FETCH_ASSOC);
            $colNames = array_column($columns, 'name');
        } else {
            $stmt = $this->connection->getPdo()->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_access_tokens'");
            $colNames = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        }
        self::assertContains('tenant_id', $colNames);

        $stmt = $this->connection->getPdo()->query("SELECT slug FROM permissions WHERE slug IN ('settings.view', 'settings.edit', 'system.logs', 'system.backups', 'plugin.manage', 'migration.manage')");
        $keys = $stmt->fetchAll(\PDO::FETCH_COLUMN);
        self::assertContains('settings.view', $keys);
        self::assertContains('settings.edit', $keys);
        self::assertContains('system.logs', $keys);
        self::assertContains('system.backups', $keys);
        self::assertContains('plugin.manage', $keys);
        self::assertContains('migration.manage', $keys);
    }
}
