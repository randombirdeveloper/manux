<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogSlugHistory;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use PHPUnit\Framework\TestCase;

class BlogSlugServiceTest extends TestCase
{
    private BlogPostRepositoryInterface $postRepo;
    private BlogSlugHistoryRepositoryInterface $slugHistoryRepo;
    private BlogSlugService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->postRepo = $this->createMock(BlogPostRepositoryInterface::class);
        $this->slugHistoryRepo = $this->createMock(BlogSlugHistoryRepositoryInterface::class);
        $this->service = new BlogSlugService($this->postRepo, $this->slugHistoryRepo);
    }

    public function testSlugifyTransformsTurkishCharactersAndPunctuation(): void
    {
        $input = 'Bu Bir Türkçe Başlık & Özel Karakter Testi - 2026!';
        $expected = 'bu-bir-turkce-baslik-ozel-karakter-testi-2026';

        $result = $this->service->slugify($input);

        $this->assertSame($expected, $result);
    }

    public function testGenerateUniqueSlugReturnsBaseWhenNoCollision(): void
    {
        $this->postRepo->method('findBySlug')->with('yeni-yazi', 'default')->willReturn(null);

        $result = $this->service->generateUniqueSlug('Yeni Yazı', null, 'default');

        $this->assertSame('yeni-yazi', $result);
    }

    public function testGenerateUniqueSlugAppendsCounterOnCollision(): void
    {
        $existingPost = new BlogPost(
            id: 5,
            tenantId: 'default',
            authorId: 1,
            currentRevisionId: 1,
            publishedRevisionId: 1,
            liveRevisionId: 1,
            slug: 'yeni-yazi',
            status: BlogPostStatus::PUBLISHED,
            readingTime: 2,
            commentStatus: 'open',
            viewCount: 0,
            createdAt: '2026-03-15 10:00:00',
            updatedAt: '2026-03-15 10:00:00'
        );

        $this->postRepo->method('findBySlug')->willReturnCallback(function (string $slug, string $tenantId) use ($existingPost) {
            if ($slug === 'yeni-yazi') {
                return $existingPost;
            }
            return null;
        });

        $result = $this->service->generateUniqueSlug('Yeni Yazı', null, 'default');

        $this->assertSame('yeni-yazi-2', $result);
    }

    public function testGenerateUniqueSlugAllowsSameSlugWhenIgnoringOwnPostId(): void
    {
        $existingPost = new BlogPost(
            id: 5,
            tenantId: 'default',
            authorId: 1,
            currentRevisionId: 1,
            publishedRevisionId: 1,
            liveRevisionId: 1,
            slug: 'yeni-yazi',
            status: BlogPostStatus::PUBLISHED,
            readingTime: 2,
            commentStatus: 'open',
            viewCount: 0,
            createdAt: '2026-03-15 10:00:00',
            updatedAt: '2026-03-15 10:00:00'
        );

        $this->postRepo->method('findBySlug')->with('yeni-yazi', 'default')->willReturn($existingPost);

        $result = $this->service->generateUniqueSlug('Yeni Yazı', 5, 'default');

        $this->assertSame('yeni-yazi', $result);
    }

    public function testFindRedirectReturnsNewSlugWhenFound(): void
    {
        $history = new BlogSlugHistory(
            id: 1,
            tenantId: 'default',
            postId: 10,
            oldSlug: 'eski-baslik',
            newSlug: 'yeni-baslik',
            entityType: 'post',
            createdAt: '2026-03-15 10:00:00'
        );

        $this->slugHistoryRepo->method('findRedirect')->with('default', 'eski-baslik', 'post')->willReturn($history);

        $result = $this->service->findRedirect('default', 'eski-baslik', 'post');

        $this->assertSame('yeni-baslik', $result);
    }

    public function testFindRedirectReturnsNullWhenNotFound(): void
    {
        $this->slugHistoryRepo->method('findRedirect')->with('default', 'bilinmeyen', 'post')->willReturn(null);

        $result = $this->service->findRedirect('default', 'bilinmeyen', 'post');

        $this->assertNull($result);
    }
}
