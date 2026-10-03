<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\IndexabilityPolicy;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\TestCase;

final class CanonicalAndIndexabilityFixTest extends TestCase
{
    public function testCanonicalUrlDoesNotDuplicateQueryParamsFromRequestPath(): void
    {
        $builder = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de']);

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'search',
            locale: 'tr',
            page: 1,
            queryParams: ['q' => 'PHP', 'page' => '1'],
            visibility: 'public',
            contentType: 'search',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/search?q=PHP'
        );

        $canonical = $builder->build($context);

        self::assertSame('https://forum.test/search', $canonical);
        self::assertStringNotContainsString('?q=PHP?q=PHP', $canonical);
    }

    public function testCanonicalUrlPreservesPageNumberGreaterThanOne(): void
    {
        $builder = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de']);

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'threads.show',
            locale: 'tr',
            page: 3,
            queryParams: ['page' => 3, 'utm_source' => 'newsletter'],
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/t/sample-thread?page=3&utm_source=newsletter'
        );

        $canonical = $builder->build($context);

        self::assertSame('https://forum.test/t/sample-thread?page=3', $canonical);
        self::assertStringNotContainsString('utm_source', $canonical);
    }

    public function testSearchPagesAreMarkedNonIndexable(): void
    {
        $policy = new IndexabilityPolicy();

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'search',
            locale: 'tr',
            page: 1,
            queryParams: ['q' => 'PHP'],
            visibility: 'public',
            contentType: 'search',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/search?q=PHP'
        );

        self::assertFalse($policy->isIndexable($context));
        self::assertFalse($policy->isSitemapEligible($context));
    }
}
