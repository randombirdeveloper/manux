<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Seo\Contributors\SiteSeoContributor;
use App\Seo\Contributors\ThreadSeoContributor;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\TestCase;

final class SeoTitleOverrideTest extends TestCase
{
    public function testSiteSeoContributorSetsFallbackTitle(): void
    {
        $contributor = new SiteSeoContributor();
        $metadata = new SeoMetadata();
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'forum.index',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: null,
            entity: null,
            revision: null,
            baseUrl: 'http://localhost',
            requestPath: '/'
        );

        $contributor->contribute($context, $metadata);

        $expectedName = (string)\App\Core\Config::get('app.name', 'Manux Forum');
        self::assertSame($expectedName, $metadata->title);
        self::assertNotNull($metadata->structuredData);
    }

    public function testThreadSeoContributorSetsThreadTitle(): void
    {
        $contributor = new ThreadSeoContributor();
        $metadata = new SeoMetadata();
        $threadEntity = (object)[
            'id' => 10,
            'title' => 'Sample Discussion Thread',
            'slug' => 'sample-discussion-thread',
            'content' => 'Sample thread body content for SEO testing.',
            'category_name' => 'General',
            'category_id' => 1,
            'user_id' => 2,
            'author_name' => 'JohnDoe',
            'created_at' => '2026-10-01 10:00:00',
            'updated_at' => '2026-10-02 12:00:00',
            'is_solved' => false,
        ];

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'threads.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: $threadEntity,
            revision: null,
            baseUrl: 'http://localhost',
            requestPath: '/threads/sample-discussion-thread'
        );

        $contributor->contribute($context, $metadata);

        self::assertSame('Sample Discussion Thread', $metadata->title);
        self::assertNotNull($metadata->structuredData);
        self::assertSame('DiscussionForumPosting', $metadata->structuredData['@type'] ?? null);
    }
}
