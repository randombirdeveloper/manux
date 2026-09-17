<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogStatsRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class BlogStatsServiceTest extends TestCase
{
    private BlogStatsRepositoryInterface $statsRepo;
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostRevisionRepositoryInterface $revisionRepo;
    private BlogStatsService $service;

    protected function setUp(): void
    {
        $this->statsRepo = $this->createMock(BlogStatsRepositoryInterface::class);
        $this->postRepo = $this->createMock(BlogPostRepositoryInterface::class);
        $this->revisionRepo = $this->createMock(BlogPostRevisionRepositoryInterface::class);
        $this->service = new BlogStatsService($this->statsRepo, $this->postRepo, $this->revisionRepo);
    }

    public function testRecordPostViewDelegatesToRepo(): void
    {
        $this->statsRepo->expects(self::once())
            ->method('recordView')
            ->with('default', 1, '127.0.0.1')
            ->willReturn(true);

        $res = $this->service->recordPostView(1, '127.0.0.1');
        self::assertTrue($res);
    }

    public function testGetPopularPostsHydratesRevisions(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, 10, null, 'slug-1', BlogPostStatus::PUBLISHED, 2, 'open', 100, '2026-01-01', '2026-01-01');
        $rev = new BlogPostRevision(10, 1, 1, 1, null, 'Title 1', null, 'Content 1', null, BlogReviewStatus::APPROVED, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('getPopular')->willReturn([$post]);
        $this->revisionRepo->method('findById')->with(10)->willReturn($rev);

        $popular = $this->service->getPopularPosts('default', 5, 30);
        self::assertCount(1, $popular);
        self::assertSame('Title 1', $popular[0]->getTitle());
    }

    public function testGetTotalViewsDelegatesToRepo(): void
    {
        $this->statsRepo->method('getTotalViews')->with('default')->willReturn(450);

        $views = $this->service->getTotalViews('default');
        self::assertSame(450, $views);
    }
}
