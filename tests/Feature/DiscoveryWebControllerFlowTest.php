<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Web\DiscoveryWebController;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Psr7Request;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Discovery\Application\Service\FeedExcerptService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedSessionManager;
use App\Tenancy\TenantResolver;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DiscoveryWebControllerFlowTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DiscoveryFeedQueryService $feedService;
    private DiscoveryWebController $controller;
    private TenantContextMiddleware $tenantMiddleware;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 4, 'name' => 'member', 'slug' => 'member', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 5, 'name' => 'guest', 'slug' => 'guest', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'testuser', 'email' => 'test@example.com', 'password_hash' => 'hash', 'role_id' => 4, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $pdo = $this->connection->getPdo();
        $pId = $pdo->query("SELECT id FROM permissions WHERE slug = 'feed.discover.view'")->fetchColumn();
        if ($pId) {
            $pdo->exec("INSERT INTO role_permissions (role_id, permission_id) VALUES (4, {$pId})");
        }

        $this->em->tableUpsert('categories', ['id' => 1, 'name' => 'General', 'slug' => 'general', 'order_position' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        for ($i = 1; $i <= 5; $i++) {
            $this->em->tableUpsert('threads', [
                'id' => $i,
                'category_id' => 1,
                'user_id' => 1,
                'title' => "Web Topic {$i}",
                'slug' => "web-topic-{$i}",
                'content' => "Test content for topic {$i}",
                'views' => $i * 5,
                'created_at' => $now,
                'updated_at' => $now,
            ], ['id']);
        }

        $preferenceService = new FeedPreferenceService($this->em);
        $sessionManager = new FeedSessionManager($this->em, null, $preferenceService);

        $rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $rbac->method('roleHasPermission')->willReturn(true);

        $this->feedService = new DiscoveryFeedQueryService($this->em, $sessionManager, new FeedExcerptService(), $rbac);
        $view = new TemplateEngine();

        $userRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        $fakeUser = new \App\Domain\Entities\User();
        $fakeUser->id = 1;
        $fakeUser->role_id = 4;
        $userRepo->method('find')->willReturn($fakeUser);

        $this->controller = new DiscoveryWebController($view, $this->feedService, $userRepo);
        $this->tenantMiddleware = new TenantContextMiddleware(new TenantResolver(), $userRepo);
    }

    public function testAuthenticatedNormalRequestReturnsHttp200(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
        $body = (string)$response->getBody();
        self::assertNotEmpty($body);
    }

    public function testHtmxRequestReturnsPartialWithoutFullLayout(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 1)
            ->withHeader('HX-Request', 'true');

        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertNotEmpty($body);
        self::assertStringNotContainsString('<!DOCTYPE html>', $body);
    }

    public function testBoostedRequestReturnsHttp200WithLayout(): void
    {
        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 1)
            ->withHeader('HX-Boosted', 'true');

        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertNotEmpty($body);
    }

    public function testLocalIpAddressThroughMiddlewareResolvesToDefaultAndReturnsHttp200(): void
    {
        $rawRequest = (new Psr7Request('GET', 'http://127.0.0.1:8000/akis', ['Host' => '127.0.0.1:8000']))
            ->withAttribute('auth_user_id', 1);

        $handler = new class ($this->controller) implements RequestHandlerInterface {
            public function __construct(private readonly DiscoveryWebController $ctrl)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->ctrl->index($request);
            }
        };

        $response = $this->tenantMiddleware->process($rawRequest, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testPreExistingThread441With127LabelDoesNotCrashWebEndpoint(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (2, 'community2', 'Community 2', 'active', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (10, 2, 'Community 2 Tech', 'c2-tech', 1, 1, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (441, 2, 10, 1, 'C2 Thread 441', 'c2-thread-441', 'Content 441', 15, '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO feed_topic_features (
            thread_id, tenant_id, category_id, author_id, title, slug, safe_excerpt,
            reply_count, view_count, like_count, random_key, is_pinned, is_locked,
            content_version, thread_created_at, updated_at
        ) VALUES (441, '127', 10, 1, 'Stale 127 Title', 'stale-127-title', 'Stale Excerpt', 0, 15, 7, 7777, 0, 0, 3, '{$now}', '{$now}')");

        $rawRequest = (new Psr7Request('GET', 'http://127.0.0.1:8000/akis', ['Host' => '127.0.0.1:8000']))
            ->withAttribute('auth_user_id', 1);

        $handler = new class ($this->controller) implements RequestHandlerInterface {
            public function __construct(private readonly DiscoveryWebController $ctrl)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->ctrl->index($request);
            }
        };

        $response = $this->tenantMiddleware->process($rawRequest, $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testEmptyFeedRendersStatusCardNotice(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("DELETE FROM feed_session_items");
        $pdo->exec("DELETE FROM feed_topic_features");
        $pdo->exec("DELETE FROM threads");

        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        self::assertStringContainsString('id="feed-empty-state"', $body);
        self::assertStringContainsString('status-card', $body);
        self::assertStringContainsString('status-card--info', $body);
        self::assertStringContainsString('id="feed-empty-state-template"', $body);
        self::assertStringContainsString((string)__('feeds.empty_desc'), $body);
    }

    public function testGuestAccessReturnsRedirectWithReturnTo(): void
    {
        $_SESSION = [];
        $rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $rbac->method('roleHasPermission')->willReturnCallback(function (int $roleId, mixed $perm): bool {
            return $roleId !== 5;
        });

        $roleRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class);
        $guestRole = new \App\Domain\Entities\Role();
        $guestRole->id = 5;
        $guestRole->name = 'guest';
        $roleRepo->method('findByCode')->with('guest')->willReturn($guestRole);

        $preferenceService = new FeedPreferenceService($this->em);
        $sessionManager = new FeedSessionManager($this->em, null, $preferenceService);
        $feedService = new DiscoveryFeedQueryService($this->em, $sessionManager, new FeedExcerptService(), $rbac);
        $controller = new DiscoveryWebController(new TemplateEngine(), $feedService, null, $roleRepo);

        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 0);

        $response = $controller->index($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('return_to=', $response->getHeaderLine('Location'));
    }

    public function testGuestAccessViaHtmxReturnsHxRedirectHeader(): void
    {
        $_SESSION = [];
        $rbac = $this->createMock(\App\Auth\RbacEngine::class);
        $rbac->method('roleHasPermission')->willReturnCallback(function (int $roleId, mixed $perm): bool {
            return $roleId !== 5;
        });

        $roleRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class);
        $guestRole = new \App\Domain\Entities\Role();
        $guestRole->id = 5;
        $guestRole->name = 'guest';
        $roleRepo->method('findByCode')->with('guest')->willReturn($guestRole);

        $preferenceService = new FeedPreferenceService($this->em);
        $sessionManager = new FeedSessionManager($this->em, null, $preferenceService);
        $feedService = new DiscoveryFeedQueryService($this->em, $sessionManager, new FeedExcerptService(), $rbac);
        $controller = new DiscoveryWebController(new TemplateEngine(), $feedService, null, $roleRepo);

        $request = (new Psr7Request('GET', 'http://localhost/akis'))
            ->withAttribute('tenant_id', 'default')
            ->withAttribute('auth_user_id', 0)
            ->withHeader('HX-Request', 'true');

        $response = $controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($response->hasHeader('HX-Redirect'));
        self::assertStringContainsString('return_to=', $response->getHeaderLine('HX-Redirect'));
    }
}
