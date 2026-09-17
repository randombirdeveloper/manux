<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class CanonicalUrlBuilderTest extends TestCase
{
    private CanonicalUrlBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de']);
    }

    public function testDefaultLocaleOmitsPrefix(): void
    {
        $context = $this->makeContext('tr', '/threads/42');
        $this->assertSame('https://forum.test/threads/42', $this->builder->build($context));
    }

    public function testNonDefaultLocaleAddsPrefix(): void
    {
        $context = $this->makeContext('en', '/threads/42');
        $this->assertSame('https://forum.test/en/threads/42', $this->builder->build($context));
    }

    public function testGermanLocaleAddsPrefix(): void
    {
        $context = $this->makeContext('de', '/categories/5');
        $this->assertSame('https://forum.test/de/categories/5', $this->builder->build($context));
    }

    public function testStripsTrackingParams(): void
    {
        $context = $this->makeContext('tr', '/threads/42', ['utm_source' => 'google', 'utm_medium' => 'cpc']);
        $this->assertSame('https://forum.test/threads/42', $this->builder->build($context));
    }

    public function testPreservesPageParam(): void
    {
        $context = $this->makeContext('tr', '/threads/42', ['page' => '3']);
        $this->assertSame('https://forum.test/threads/42?page=3', $this->builder->build($context));
    }

    public function testNormalizesPageOne(): void
    {
        $context = $this->makeContext('tr', '/threads/42', ['page' => '1']);
        $this->assertSame('https://forum.test/threads/42', $this->builder->build($context));
    }

    public function testStripsLangQueryParam(): void
    {
        $context = $this->makeContext('en', '/threads/42', ['lang' => 'en']);
        $this->assertSame('https://forum.test/en/threads/42', $this->builder->build($context));
    }

    public function testStripsExistingLocalePrefixBeforeApplying(): void
    {
        $context = $this->makeContext('de', '/en/threads/42');
        $this->assertSame('https://forum.test/de/threads/42', $this->builder->build($context));
    }

    public function testBuildForLocaleGeneratesCorrectUrls(): void
    {
        $context = $this->makeContext('tr', '/threads/42');

        $this->assertSame('https://forum.test/threads/42', $this->builder->buildForLocale($context, 'tr'));
        $this->assertSame('https://forum.test/en/threads/42', $this->builder->buildForLocale($context, 'en'));
        $this->assertSame('https://forum.test/de/threads/42', $this->builder->buildForLocale($context, 'de'));
    }

    public function testRootPathForDefaultLocale(): void
    {
        $context = $this->makeContext('tr', '/');
        $this->assertSame('https://forum.test/', $this->builder->build($context));
    }

    public function testRootPathForNonDefaultLocale(): void
    {
        $context = $this->makeContext('en', '/');
        $this->assertSame('https://forum.test/en/', $this->builder->build($context));
    }

    private function makeContext(string $locale, string $path, array $queryParams = []): SeoPageContext
    {
        return new SeoPageContext(
            tenantId: 1,
            routeName: 'test.route',
            locale: $locale,
            page: null,
            queryParams: $queryParams,
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: $path,
        );
    }
}
