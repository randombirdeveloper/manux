<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\Contributors\SiteSeoContributor;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SiteSeoContributorTest extends TestCase
{
    private SiteSeoContributor $contributor;

    protected function setUp(): void
    {
        $this->contributor = new SiteSeoContributor();
    }

    public function testPriorityIsTen(): void
    {
        $this->assertSame(10, $this->contributor->priority());
    }

    public function testContributesSiteDefaultsWhenEmpty(): void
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

        $metadata = new SeoMetadata();
        $this->contributor->contribute($context, $metadata);

        $this->assertNotNull($metadata->ogSiteName);
        $this->assertNotNull($metadata->title);
    }
}
