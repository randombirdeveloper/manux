<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\CanonicalUrlBuilder;
use App\Seo\Contracts\IndexabilityPolicyInterface;
use App\Seo\Contracts\SeoMetadataContributorInterface;
use App\Seo\HreflangBuilder;
use App\Seo\IndexabilityPolicy;
use App\Seo\SeoMetadata;
use App\Seo\SeoMetadataResolver;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SeoMetadataResolverTest extends TestCase
{
    private SeoMetadataResolver $resolver;
    private IndexabilityPolicyInterface $policy;
    private CanonicalUrlBuilder $canonical;
    private HreflangBuilder $hreflang;

    protected function setUp(): void
    {
        $this->policy = new IndexabilityPolicy();
        $this->canonical = new CanonicalUrlBuilder('tr', ['tr', 'en', 'de'], 'https://forum.test');
        $this->hreflang = new HreflangBuilder($this->canonical, 'tr', ['tr', 'en', 'de']);
        $this->resolver = new SeoMetadataResolver(
            $this->policy,
            $this->canonical,
            $this->hreflang,
            'tr',
            ['tr', 'en', 'de']
        );
    }

    public function testResolvesDefaultMetadata(): void
    {
        $context = $this->makeContext('tr', '/threads/my-thread', 'thread.show', 'thread');

        $meta = $this->resolver->resolve($context);

        $this->assertSame('https://forum.test/threads/my-thread', $meta->canonicalUrl);
        $this->assertSame('index,follow', $meta->robots);
        $this->assertSame('article', $meta->ogType);
        $this->assertNotEmpty($meta->hreflangLinks);
    }

    public function testContributorsModifyMetadataInPriorityOrder(): void
    {
        $contributorLow = new class () implements SeoMetadataContributorInterface {
            public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
            {
                $metadata->title = 'Low Priority Title';
                $metadata->description = 'Low Priority Description';
            }

            public function priority(): int
            {
                return 10;
            }
        };

        $contributorHigh = new class () implements SeoMetadataContributorInterface {
            public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
            {
                $metadata->title = 'High Priority Title';
            }

            public function priority(): int
            {
                return 100;
            }
        };

        $this->resolver->addContributor($contributorLow);
        $this->resolver->addContributor($contributorHigh);

        $context = $this->makeContext('tr', '/', 'home', 'home');

        $meta = $this->resolver->resolve($context);

        $this->assertSame('High Priority Title', $meta->title);
        $this->assertSame('Low Priority Description', $meta->description);
    }

    public function testNonIndexablePageGetsNoindexRobots(): void
    {
        $context = $this->makeContext('tr', route_path('search.results') . '?q=test', 'search.index', 'search', ['q' => 'test']);

        $meta = $this->resolver->resolve($context);

        $this->assertSame('noindex,follow', $meta->robots);
    }

    public function testPaginatedPageAppendsPageNumberToTitle(): void
    {
        $contributor = new class () implements SeoMetadataContributorInterface {
            public function contribute(SeoPageContext $context, SeoMetadata $metadata): void
            {
                $metadata->title = 'Genel Tartışma';
            }

            public function priority(): int
            {
                return 50;
            }
        };

        $this->resolver->addContributor($contributor);

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 3,
            queryParams: ['page' => '3'],
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/threads/discussion?page=3'
        );

        $meta = $this->resolver->resolve($context);

        $this->assertStringContainsString('3', $meta->title);
    }

    private function makeContext(
        string $locale,
        string $path,
        string $routeName,
        string $contentType,
        array $queryParams = [],
        ?int $page = 1
    ): SeoPageContext {
        return new SeoPageContext(
            tenantId: 1,
            routeName: $routeName,
            locale: $locale,
            page: $page,
            queryParams: $queryParams,
            visibility: 'public',
            contentType: $contentType,
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: $path
        );
    }
}
