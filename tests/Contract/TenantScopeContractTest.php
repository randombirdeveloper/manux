<?php

declare(strict_types=1);

namespace Tests\Contract;

use App\Application\Contracts\EntityStoreInterface;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRatingRepository;
use App\Tenancy\Contracts\TenantAwareRepositoryInterface;
use App\Tenancy\TenantContext;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TenantScopeContractTest extends TestCase
{
    protected function tearDown(): void
    {
        TenantContext::reset();
        parent::tearDown();
    }

    public function testTenantContextCurrentTenantManagement(): void
    {
        TenantContext::reset();
        $this->assertSame('default', TenantContext::getCurrentTenant());
        $this->assertSame('default', TenantContext::getTenantId());

        TenantContext::setCurrentTenant('acme_corp');
        $this->assertSame('acme_corp', TenantContext::getCurrentTenant());
        $this->assertSame('acme_corp', TenantContext::getTenantId());

        TenantContext::reset();
        $this->assertSame('default', TenantContext::getCurrentTenant());
    }

    public function testTenantContextRunAsScoping(): void
    {
        TenantContext::reset();

        $scopedVal = TenantContext::runAs('tenant_isolated', function (): string {
            return TenantContext::getCurrentTenant();
        });

        $this->assertSame('tenant_isolated', $scopedVal);
        $this->assertSame('default', TenantContext::getCurrentTenant());
    }

    public function testTenantContextMiddlewarePropagatesTenant(): void
    {
        $middleware = new TenantContextMiddleware();
        $request = (new Psr7Request('GET', '/topics'))->withHeader('X-Tenant-ID', 'custom_tenant');

        $capturedTenantInContext = null;
        $capturedTenantInAttribute = null;

        $handler = new class (function (ServerRequestInterface $req) use (&$capturedTenantInContext, &$capturedTenantInAttribute): ResponseInterface {
            $capturedTenantInContext = TenantContext::getCurrentTenant();
            $capturedTenantInAttribute = $req->getAttribute('tenant_id');
            return new Psr7Response(200, [], 'OK');
        }) implements RequestHandlerInterface {
            public function __construct(private readonly \Closure $cb)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return ($this->cb)($request);
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('custom_tenant', $capturedTenantInContext);
        $this->assertSame('custom_tenant', $capturedTenantInAttribute);
    }

    public function testRepositoriesImplementTenantAwareInterfaceAndApplyScope(): void
    {
        $mockStore = $this->createMock(EntityStoreInterface::class);

        $repos = [
            new EntityManagerBookmarkRepository($mockStore),
            new EntityManagerSubscriptionRepository($mockStore),
            new EntityManagerThreadRatingRepository($mockStore),
        ];

        foreach ($repos as $repo) {
            $this->assertInstanceOf(TenantAwareRepositoryInterface::class, $repo);

            TenantContext::runAs('tenant_unit_test', function () use ($repo): void {
                $this->assertSame('tenant_unit_test', $repo->getTenantId());

                $scoped = $repo->applyTenantScope(['is_active' => 1]);
                $this->assertArrayHasKey('tenant_id', $scoped);
                $this->assertSame('tenant_unit_test', $scoped['tenant_id']);

                $explicit = $repo->applyTenantScope(['tenant_id' => 'preserved_tenant']);
                $this->assertSame('preserved_tenant', $explicit['tenant_id']);
            });
        }
    }
}
