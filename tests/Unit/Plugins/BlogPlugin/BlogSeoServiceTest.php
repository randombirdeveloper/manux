<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogSeoService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use PHPUnit\Framework\TestCase;

class BlogSeoServiceTest extends TestCase
{
    private BlogSeoService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BlogSeoService();
    }

    public function testGenerateJsonLdWithLiveRevision(): void
    {
        $post = new BlogPost(
            id: 10,
            tenantId: 'default',
            authorId: 1,
            currentRevisionId: 1,
            publishedRevisionId: 1,
            liveRevisionId: 1,
            slug: 'test-makale',
            status: BlogPostStatus::PUBLISHED,
            readingTime: 3,
            commentStatus: 'open',
            viewCount: 15,
            createdAt: '2026-03-15 10:00:00',
            updatedAt: '2026-03-15 12:00:00',
            publishedAt: '2026-03-15 12:00:00'
        );
        $post->setAuthorData(['username' => 'JohnDoe']);

        $rev = new BlogPostRevision(
            id: 1,
            postId: 10,
            revisionNumber: 1,
            authorId: 1,
            reviewerId: 2,
            title: 'Test Makale Başlığı',
            excerpt: 'Özet metin',
            content: '<p>İçerik buradadır</p>',
            coverImagePath: '/uploads/cover.jpg',
            status: BlogReviewStatus::APPROVED,
            version: 1,
            feedbackNote: null,
            createdAt: '2026-03-15 10:00:00',
            updatedAt: '2026-03-15 12:00:00'
        );
        $post->setLiveRevision($rev);

        $jsonLd = $this->service->generateJsonLd($post, 'Test Forum', 'https://example.com');

        $this->assertSame('https://schema.org', $jsonLd['@context']);
        $this->assertSame('BlogPosting', $jsonLd['@type']);
        $this->assertSame('Test Makale Başlığı', $jsonLd['headline']);
        $this->assertSame('Özet metin', $jsonLd['description']);
        $this->assertSame('JohnDoe', $jsonLd['author']['name']);
        $this->assertSame('Test Forum', $jsonLd['publisher']['name']);
        $this->assertSame('https://example.com/blog/yazi/test-makale', $jsonLd['mainEntityOfPage']['@id']);
        $this->assertSame('/uploads/cover.jpg', $jsonLd['image']);
    }

    public function testGenerateOpenGraphMetadata(): void
    {
        $post = new BlogPost(
            id: 20,
            tenantId: 'default',
            authorId: 2,
            currentRevisionId: 2,
            publishedRevisionId: 2,
            liveRevisionId: 2,
            slug: 'harika-bir-yazi',
            status: BlogPostStatus::PUBLISHED,
            readingTime: 5,
            commentStatus: 'open',
            viewCount: 50,
            createdAt: '2026-03-16 09:00:00',
            updatedAt: '2026-03-16 09:00:00',
            publishedAt: '2026-03-16 09:00:00'
        );

        $rev = new BlogPostRevision(
            id: 2,
            postId: 20,
            revisionNumber: 1,
            authorId: 2,
            reviewerId: null,
            title: 'Harika Bir Yazı',
            excerpt: null,
            content: 'Uzun bir blog içeriği metni burada yer alıyor.',
            coverImagePath: '/uploads/og-image.png',
            status: BlogReviewStatus::APPROVED,
            version: 1,
            feedbackNote: null,
            createdAt: '2026-03-16 09:00:00',
            updatedAt: '2026-03-16 09:00:00'
        );
        $post->setCurrentRevision($rev);

        $og = $this->service->generateOpenGraph($post, 'Tech Community', 'https://community.org');

        $this->assertSame('Harika Bir Yazı', $og['og:title']);
        $this->assertSame('Uzun bir blog içeriği metni burada yer alıyor.', $og['og:description']);
        $this->assertSame('article', $og['og:type']);
        $this->assertSame('https://community.org/blog/yazi/harika-bir-yazi', $og['og:url']);
        $this->assertSame('Tech Community', $og['og:site_name']);
        $this->assertSame('/uploads/og-image.png', $og['og:image']);
    }
}
