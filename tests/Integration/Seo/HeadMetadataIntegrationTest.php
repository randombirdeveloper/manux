<?php

declare(strict_types=1);

namespace Tests\Integration\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\Contributors\SiteSeoContributor;
use App\Seo\Contributors\ThreadSeoContributor;
use App\Seo\HreflangBuilder;
use App\Seo\IndexabilityPolicy;
use App\Seo\OpenGraphBuilder;
use App\Seo\SeoMetadataRenderer;
use App\Seo\SeoMetadataResolver;
use App\Seo\SeoPageContext;
use App\Seo\StructuredDataBuilder;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class HeadMetadataIntegrationTest extends TestCase
{
    private SeoMetadataResolver $resolver;
    private SeoMetadataRenderer $renderer;

    protected function setUp(): void
    {
        parent::setUp();
        $policy = new IndexabilityPolicy();
        $canonical = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de'], 'https://forum.example.com');
        $hreflang = new HreflangBuilder($canonical, 'tr', ['tr', 'en', 'de']);
        $this->resolver = new SeoMetadataResolver(
            $policy,
            $canonical,
            $hreflang,
            'tr',
            ['tr', 'en', 'de']
        );
        $this->resolver->addContributor(new ThreadSeoContributor());
        $this->resolver->addContributor(new SiteSeoContributor());
        $this->renderer = new SeoMetadataRenderer();
    }

    public function testTenantMetadataIsolation(): void
    {
        $contextTenant1 = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: [
                'id' => 10,
                'title' => 'Tenant 1 Konusu',
                'description' => 'Tenant 1 Açıklama',
                'author' => 'User1',
                'reply_count' => 5,
            ],
            revision: null,
            baseUrl: 'https://forum.example.com',
            requestPath: '/threads/10'
        );

        $contextTenant2 = new SeoPageContext(
            tenantId: 2,
            routeName: 'thread.show',
            locale: 'en',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: [
                'id' => 20,
                'title' => 'Tenant 2 Topic',
                'description' => 'Tenant 2 Description',
                'author' => 'User2',
                'reply_count' => 3,
            ],
            revision: null,
            baseUrl: 'https://sub.forum.example.com',
            requestPath: '/threads/20'
        );

        $meta1 = $this->resolver->resolve($contextTenant1);
        $meta2 = $this->resolver->resolve($contextTenant2);

        $html1 = $this->renderer->render($meta1);
        $html2 = $this->renderer->render($meta2);

        $this->assertStringContainsString('Tenant 1 Konusu', $html1);
        $this->assertStringNotContainsString('Tenant 2 Topic', $html1);
        $this->assertStringContainsString('Tenant 2 Topic', $html2);
        $this->assertStringNotContainsString('Tenant 1 Konusu', $html2);
    }

    public function testSingleCanonicalTitleAndDescription(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 1,
            queryParams: ['utm_source' => 'twitter'],
            visibility: 'public',
            contentType: 'thread',
            entity: [
                'id' => 101,
                'title' => 'Kritik Güvenlik Güncellemesi',
                'content' => 'Güvenlik güncellemesi detayları',
            ],
            revision: null,
            baseUrl: 'https://forum.example.com',
            requestPath: '/threads/101'
        );

        $metadata = $this->resolver->resolve($context);
        $html = $this->renderer->render($metadata);

        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertSame(1, substr_count($html, '</title>'));
        $this->assertSame(1, substr_count($html, 'rel="canonical"'));
        $this->assertSame(1, substr_count($html, 'name="description"'));
        $this->assertStringNotContainsString('utm_source', $html);
    }

    public function testPaginatedSeoTitleAndCanonical(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 3,
            queryParams: ['page' => '3'],
            visibility: 'public',
            contentType: 'thread',
            entity: [
                'id' => 50,
                'title' => 'Uzun Tartışma Konusu',
            ],
            revision: null,
            baseUrl: 'https://forum.example.com',
            requestPath: '/threads/50'
        );

        $metadata = $this->resolver->resolve($context);
        $html = $this->renderer->render($metadata);

        $this->assertStringContainsString('3', $metadata->title ?? '');
        $this->assertStringContainsString('page=3', $metadata->canonicalUrl ?? '');
        $this->assertStringContainsString('rel="canonical" href="https://forum.example.com/threads/50?page=3"', $html);
    }

    public function testRestrictedContentCannotBeIndexed(): void
    {
        $privateContext = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'private',
            contentType: 'thread',
            entity: [
                'id' => 88,
                'title' => 'Özel Yönetim Konusu',
            ],
            revision: null,
            baseUrl: 'https://forum.example.com',
            requestPath: '/threads/88'
        );

        $metadata = $this->resolver->resolve($privateContext);
        $html = $this->renderer->render($metadata);

        $this->assertStringContainsString('noindex', $metadata->robots);
        $this->assertStringContainsString('name="robots" content="noindex,follow"', $html);
    }
}
