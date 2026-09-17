<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\HreflangBuilder;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class HreflangBuilderTest extends TestCase
{
    private HreflangBuilder $builder;

    protected function setUp(): void
    {
        $canonical = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de'], 'https://forum.test');
        $this->builder = new HreflangBuilder($canonical, 'tr', ['tr', 'en', 'de']);
    }

    public function testBuildGeneratesAllSupportedLocales(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/threads/test-slug'
        );

        $links = $this->builder->build($context);

        $this->assertArrayHasKey('tr', $links);
        $this->assertArrayHasKey('en', $links);
        $this->assertArrayHasKey('de', $links);
        $this->assertSame('https://forum.test/threads/test-slug', $links['tr']);
        $this->assertSame('https://forum.test/en/threads/test-slug', $links['en']);
        $this->assertSame('https://forum.test/de/threads/test-slug', $links['de']);
    }

    public function testXDefaultReturnsDefaultLocaleUrl(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'en',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/en/threads/test-slug'
        );

        $xDefault = $this->builder->xDefaultUrl($context);
        $this->assertSame('https://forum.test/threads/test-slug', $xDefault);
    }

    public function testRenderHtmlProducesCorrectLinkTags(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'home',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'home',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/'
        );

        $html = $this->builder->renderHtml($context);

        $this->assertStringContainsString('<link rel="alternate" hreflang="tr" href="https://forum.test/">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="https://forum.test/en/">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="de" href="https://forum.test/de/">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="https://forum.test/">', $html);
    }
}
