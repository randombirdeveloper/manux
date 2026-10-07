<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Container;
use App\Core\Routing\LocalizedPathResolver;
use App\Core\Routing\RouteCatalog;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\LocalizationPolicy;
use App\Domain\Entities\RouteAlias;
use App\Http\Middlewares\RouteAliasMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Operations\Domain\Repository\LocalizationPolicyRepositoryInterface;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseLocalizationPolicyRepository;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class RouteAliasMiddlewareTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseLocalizationPolicyRepository $repository;
    private RouteAliasMiddleware $middleware;

    protected function setUp(): void
    {
        parent::setUp();

        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseLocalizationPolicyRepository($this->em);
        $this->middleware = new RouteAliasMiddleware($this->repository);

        $container = Container::getInstance();
        $container->instance(LocalizationPolicyRepositoryInterface::class, $this->repository);
        $container->instance('tenant_id', 'default');

        $catalog = RouteCatalog::getDefaultInstance();
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $policy->url_mode = 'follow_interface';
        $policy->url_prefix_mode = 'all';
        $resolver = new LocalizedPathResolver(['en', 'tr', 'de'], $policy);
        $catalog->setPathResolver($resolver);
    }

    private function createDummyHandler(string $body = 'ok', int $status = 200): RequestHandlerInterface
    {
        return new class ($body, $status) implements RequestHandlerInterface {
            public function __construct(private string $body, private int $status)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response($this->status);
                $response->getBody()->write($this->body);
                return $response;
            }
        };
    }

    public function testGetRequestToLegacyUrlIsRedirected301WithQueryPreserved(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $policy->url_mode = 'follow_interface';
        $policy->url_prefix_mode = 'all';
        $this->repository->save($policy);

        $alias = new RouteAlias();
        $alias->tenant_id = 'default';
        $alias->http_method = 'GET';
        $alias->source_path_pattern = '/legacy/topic/{id}';
        $alias->target_route_name = 'threads.show';
        $alias->source_locale = 'tr';
        $alias->created_revision = 1;
        $alias->is_active = 1;
        $this->repository->saveAlias($alias);

        $request = new Psr7Request('GET', '/legacy/topic/42?page=2&sort=desc');
        $response = $this->middleware->process($request, $this->createDummyHandler());

        $this->assertSame(301, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        $this->assertStringContainsString(route_path('threads.show', ['id' => 42], 'tr'), $location);
        $this->assertStringContainsString('page=2&sort=desc', $location);
    }

    public function testHeadRequestIsAlsoRedirected301(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $this->repository->save($policy);

        $alias = new RouteAlias();
        $alias->tenant_id = 'default';
        $alias->http_method = 'GET';
        $alias->source_path_pattern = '/legacy/topic/{id}';
        $alias->target_route_name = 'threads.show';
        $alias->source_locale = 'tr';
        $alias->is_active = 1;
        $this->repository->saveAlias($alias);

        $request = new Psr7Request('HEAD', '/legacy/topic/99');
        $response = $this->middleware->process($request, $this->createDummyHandler());

        $this->assertSame(301, $response->getStatusCode());
        $this->assertStringContainsString(route_path('threads.show', ['id' => 99], 'tr'), $response->getHeaderLine('Location'));
    }

    public function testPostRequestIsNotRedirectedWith301(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $this->repository->save($policy);

        $alias = new RouteAlias();
        $alias->tenant_id = 'default';
        $alias->http_method = 'GET';
        $alias->source_path_pattern = rawurldecode(route_path('threads.show', ['id' => '{id}'], 'tr'));
        $alias->target_route_name = 'threads.show';
        $alias->source_locale = 'tr';
        $alias->is_active = 1;
        $this->repository->saveAlias($alias);

        $request = new Psr7Request('POST', route_path('threads.show', ['slug' => 42], 'tr'));
        $response = $this->middleware->process($request, $this->createDummyHandler('handled-post', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('handled-post', (string)$response->getBody());
    }

    public function testSignedUrlBypassesAliasRedirection(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $this->repository->save($policy);

        $alias = new RouteAlias();
        $alias->tenant_id = 'default';
        $alias->http_method = 'GET';
        $alias->source_path_pattern = rawurldecode(route_path('threads.show', ['id' => '{id}'], 'tr'));
        $alias->target_route_name = 'threads.show';
        $alias->source_locale = 'tr';
        $alias->is_active = 1;
        $this->repository->saveAlias($alias);

        $request = new Psr7Request('GET', route_path('threads.show', ['slug' => 42], 'tr') . '?signature=secret_hash&expires=1800000000');
        $response = $this->middleware->process($request, $this->createDummyHandler('signed-ok', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('signed-ok', (string)$response->getBody());
    }

    public function testLegacyPolicyModeBypassesAliasRedirection(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'legacy';
        $this->repository->save($policy);

        $alias = new RouteAlias();
        $alias->tenant_id = 'default';
        $alias->http_method = 'GET';
        $alias->source_path_pattern = rawurldecode(route_path('threads.show', ['id' => '{id}'], 'tr'));
        $alias->target_route_name = 'threads.show';
        $alias->source_locale = 'tr';
        $alias->is_active = 1;
        $this->repository->saveAlias($alias);

        $request = new Psr7Request('GET', route_path('threads.show', ['slug' => 42], 'tr'));
        $response = $this->middleware->process($request, $this->createDummyHandler('legacy-pass', 200));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('legacy-pass', (string)$response->getBody());
    }

    public function testApiAndAdminEndpointsBypassAliasRedirection(): void
    {
        $policy = LocalizationPolicy::createDefault('default');
        $policy->url_behavior_version = 'managed';
        $this->repository->save($policy);

        $requestApi = new Psr7Request('GET', route_path('api.v1.delete.threads.id', ['id' => 42]));
        $response = $this->middleware->process($requestApi, $this->createDummyHandler('api-ok', 200));
        $this->assertSame(200, $response->getStatusCode());

        $requestAdmin = new Psr7Request('GET', '/admin/threads');
        $responseAdmin = $this->middleware->process($requestAdmin, $this->createDummyHandler('admin-ok', 200));
        $this->assertSame(200, $responseAdmin->getStatusCode());
    }

    protected function tearDown(): void
    {
        RouteCatalog::setDefaultInstance(null);
        Container::setInstance(null);
        parent::tearDown();
    }
}
