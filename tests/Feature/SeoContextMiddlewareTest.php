<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Http\Middlewares\SeoContextMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Seo\SeoContextFactory;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use App\Seo\SitemapGenerator;
use App\Tenancy\TenantContext;
use App\View\TemplateEngine;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

#[Group('seo')]
final class SeoContextMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        TemplateEngine::clearShared();
        TenantContext::reset();
        parent::tearDown();
    }

    public function testMiddlewareAttachesSeoContextAndMetadataOnGetRequest(): void
    {
        $middleware = new SeoContextMiddleware();

        $request = new Psr7Request('GET', '/threads/sample-thread');
        $request = $request->withAttribute('route_name', 'threads.show')
            ->withAttribute('locale', 'tr')
            ->withAttribute('tenant_id', 2);

        $handler = new class () implements RequestHandlerInterface {
            public ?ServerRequestInterface $capturedRequest = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedRequest = $request;
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertNotNull($handler->capturedRequest);

        $context = $handler->capturedRequest->getAttribute('seo_context');
        self::assertInstanceOf(SeoPageContext::class, $context);
        self::assertSame('threads.show', $context->routeName);
        self::assertSame('tr', $context->locale);
        self::assertSame(2, $context->tenantId);

        $metadata = $handler->capturedRequest->getAttribute('seo_metadata');
        self::assertInstanceOf(SeoMetadata::class, $metadata);
        self::assertTrue($metadata->hasCanonical());
        self::assertNotEmpty($metadata->hreflangLinks);

        self::assertSame($context, TemplateEngine::getShared('__seoContext'));
        self::assertSame($metadata, TemplateEngine::getShared('__seoMetadata'));
    }

    public function testMiddlewareIgnoresNonGetRequests(): void
    {
        $middleware = new SeoContextMiddleware();

        $request = new Psr7Request('POST', '/threads/create');
        $handler = new class () implements RequestHandlerInterface {
            public ?ServerRequestInterface $capturedRequest = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedRequest = $request;
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame(200, $response->getStatusCode());
        self::assertNull($handler->capturedRequest->getAttribute('seo_context'));
        self::assertNull($handler->capturedRequest->getAttribute('seo_metadata'));
    }

    public function testTenantResolutionPreservesExplicitAndCustomTenants(): void
    {
        $factory = new SeoContextFactory(null, 'tr', 'https://forum.example.com');

        TenantContext::setTenantId('5');
        $context = $factory->createContext('forum.index');
        self::assertSame(5, $context->tenantId);

        TenantContext::reset();
        $contextDefault = $factory->createContext('forum.index');
        self::assertSame(1, $contextDefault->tenantId);

        $contextExplicit = $factory->createContext('forum.index', null, [], 1, null, 9);
        self::assertSame(9, $contextExplicit->tenantId);
    }

    public function testSitemapGeneratorProducesCorrectRouteUrls(): void
    {
        $cat = new Category();
        $cat->id = 7;
        $cat->name = 'General Discussion';
        $cat->slug = 'general-discussion';

        $t = new Thread();
        $t->id = 42;
        $t->title = 'Welcome Post';
        $t->slug = 'welcome-post';
        $t->created_at = '2026-10-01 10:00:00';

        $em = $this->createMock(\App\Application\Contracts\EntityStoreInterface::class);
        $em->method('findAll')->willReturnCallback(function (string $class) use ($cat, $t): array {
            if ($class === Category::class) {
                return [$cat];
            }
            if ($class === Thread::class) {
                return [$t];
            }
            return [];
        });

        $generator = new SitemapGenerator($em, 'https://forum.example.com');
        $xml = $generator->generate();

        $expectedCategoryPath = route_path('categories.show', ['slug' => 'general-discussion', 'id' => '7']);
        $expectedThreadPath = route_path('threads.show', ['slug' => 'welcome-post', 'id' => '42']);

        self::assertStringContainsString('https://forum.example.com' . $expectedCategoryPath, $xml);
        self::assertStringContainsString('https://forum.example.com' . $expectedThreadPath, $xml);
        self::assertStringNotContainsString('https://forum.example.com/thread/42', $xml);
    }
}
