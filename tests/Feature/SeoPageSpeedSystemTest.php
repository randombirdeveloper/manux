<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Http\Controllers\Web\SitemapWebController;
use App\Http\Psr7Request;
use App\Plugins\SiteSeoPlugin\Services\SiteSeoService;
use App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService;
use App\Seo\SitemapGenerator;
use App\Seo\StructuredDataBuilder;
use App\View\ResponsivePicture;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SeoPageSpeedSystemTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        parent::setUp();
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($connection);
    }

    public function testSitemapAndRobotsController(): void
    {
        $generator = new SitemapGenerator($this->em, 'https://forum.example.com');
        $controller = new SitemapWebController($generator, 'https://forum.example.com');

        $request = new Psr7Request('GET', route_path('seo.sitemap'));
        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/xml; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $body = (string)$response->getBody();
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $body);
        $this->assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $body);
        $this->assertStringContainsString('https://forum.example.com/', $body);

        $robotsReq = new Psr7Request('GET', route_path('seo.robots'));
        $robotsRes = $controller->robots($robotsReq);

        $this->assertSame(200, $robotsRes->getStatusCode());
        $this->assertSame('text/plain; charset=UTF-8', $robotsRes->getHeaderLine('Content-Type'));
        $robotsBody = (string)$robotsRes->getBody();
        $this->assertStringContainsString('User-agent: *', $robotsBody);
        $this->assertStringContainsString('Disallow: /admin/', $robotsBody);
        $this->assertStringContainsString('Sitemap: https://forum.example.com/sitemap.xml', $robotsBody);
    }

    public function testStructuredDataBuilderWebSiteAndBreadcrumbs(): void
    {
        $builder = new StructuredDataBuilder();
        $websiteSchema = $builder->buildWebSite('Manux Forum', 'https://forum.example.com', 'https://forum.example.com/search?q={search_term_string}');

        $this->assertSame('https://schema.org', $websiteSchema['@context']);
        $this->assertSame('WebSite', $websiteSchema['@type']);
        $this->assertSame('Manux Forum', $websiteSchema['name']);
        $this->assertSame('https://forum.example.com', $websiteSchema['url']);
        $this->assertArrayHasKey('potentialAction', $websiteSchema);

        $breadcrumbs = [
            ['name' => 'Home', 'url' => '/'],
            ['name' => 'General', 'url' => route_path('categories.show', ['slug' => 'general'])],
            ['name' => 'First Topic', 'url' => '/threads/1'],
        ];
        $breadcrumbSchema = $builder->buildBreadcrumbs($breadcrumbs, 'https://forum.example.com');

        $this->assertSame('BreadcrumbList', $breadcrumbSchema['@type']);
        $this->assertCount(3, $breadcrumbSchema['itemListElement']);
        $this->assertSame(1, $breadcrumbSchema['itemListElement'][0]['position']);
        $this->assertSame('Home', $breadcrumbSchema['itemListElement'][0]['name']);
        $this->assertSame('https://forum.example.com/', $breadcrumbSchema['itemListElement'][0]['item']);
    }

    public function testSiteSeoServiceRichMetaAndStructuredData(): void
    {
        $service = new SiteSeoService();
        $meta = $service->renderHeadMeta();

        $this->assertStringContainsString('property="og:site_name"', $meta);
        $this->assertStringContainsString('property="og:locale"', $meta);
        $this->assertStringContainsString('name="twitter:card"', $meta);
        $this->assertStringContainsString('type="application/ld+json"', $meta);
        $this->assertStringContainsString('"@type": "WebSite"', $meta);
    }

    public function testThreadSeoServiceArticleMetaAndCanonical(): void
    {
        $service = new ThreadSeoService();
        $meta = $service->renderHeadMeta(123);

        $this->assertStringContainsString('property="og:type" content="article"', $meta);
        $this->assertStringContainsString('name="twitter:card"', $meta);
        $this->assertStringContainsString('rel="canonical"', $meta);
        $this->assertStringContainsString(route_path('threads.show', ['id' => 123]), $meta);
    }

    public function testResponsivePictureDimensionsAndAttributes(): void
    {
        $html = ResponsivePicture::render(
            '/attachments/1/image/original',
            [
                'webp' => [320 => '/attachments/1/image/320.webp', 640 => '/attachments/1/image/640.webp'],
                'avif' => [320 => '/attachments/1/image/320.avif'],
            ],
            'Sample Image',
            'test-img-class',
            800,
            450
        );

        $this->assertStringContainsString('<picture>', $html);
        $this->assertStringContainsString('type="image/avif"', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('decoding="async"', $html);
        $this->assertStringContainsString('width="800"', $html);
        $this->assertStringContainsString('height="450"', $html);
        $this->assertStringContainsString('sizes="(max-width: 640px) 100vw', $html);
        $this->assertStringContainsString('alt="Sample Image"', $html);
    }
}
