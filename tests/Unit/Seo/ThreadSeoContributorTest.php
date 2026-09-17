<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\Contributors\ThreadSeoContributor;
use App\Seo\SeoMetadata;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class ThreadSeoContributorTest extends TestCase
{
    private ThreadSeoContributor $contributor;

    protected function setUp(): void
    {
        $this->contributor = new ThreadSeoContributor();
    }

    public function testPriorityIsOneHundred(): void
    {
        $this->assertSame(100, $this->contributor->priority());
    }

    public function testContributesThreadMetadata(): void
    {
        $thread = [
            'id' => 42,
            'title' => 'Harika Bir Konu Başlığı',
            'content' => '<p>Bu konunun içeriği burada yer almaktadır.</p>',
            'created_at' => '2026-09-12 10:00:00',
            'author_username' => 'yazar1',
            'reply_count' => 5,
        ];

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'thread.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'thread',
            entity: $thread,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/threads/42'
        );

        $metadata = new SeoMetadata();
        $this->contributor->contribute($context, $metadata);

        $this->assertSame('Harika Bir Konu Başlığı', $metadata->title);
        $this->assertSame('Bu konunun içeriği burada yer almaktadır.', $metadata->description);
        $this->assertSame('article', $metadata->ogType);
        $this->assertIsArray($metadata->structuredData);
        $this->assertSame('DiscussionForumPosting', $metadata->structuredData['@type']);
    }

    public function testContributesCategoryMetadata(): void
    {
        $category = [
            'id' => 5,
            'name' => 'Teknoloji',
            'slug' => 'teknoloji',
            'description' => 'Teknoloji ile ilgili tartışmalar ve haberler',
        ];

        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'category.show',
            locale: 'tr',
            page: 1,
            queryParams: [],
            visibility: 'public',
            contentType: 'category',
            entity: $category,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/categories/teknoloji'
        );

        $metadata = new SeoMetadata();
        $this->contributor->contribute($context, $metadata);

        $this->assertSame('Teknoloji', $metadata->title);
        $this->assertSame('Teknoloji ile ilgili tartışmalar ve haberler', $metadata->description);
        $this->assertSame('website', $metadata->ogType);
        $this->assertIsArray($metadata->structuredData);
        $this->assertSame('CollectionPage', $metadata->structuredData['@type']);
    }
}
