<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Events\EventDispatcher;
use App\Exceptions\OptimisticLockException;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\Application\Services\BlogSlugService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPostRevision;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BlogPostServiceTest extends TestCase
{
    private BlogPostRepositoryInterface $postRepo;
    private BlogPostRevisionRepositoryInterface $revisionRepo;
    private BlogSlugHistoryRepositoryInterface $slugHistoryRepo;
    private BlogSlugService $slugService;
    private EventDispatcher $dispatcher;
    private BlogPostService $service;

    protected function setUp(): void
    {
        $this->postRepo = $this->createMock(BlogPostRepositoryInterface::class);
        $this->revisionRepo = $this->createMock(BlogPostRevisionRepositoryInterface::class);
        $this->slugHistoryRepo = $this->createMock(BlogSlugHistoryRepositoryInterface::class);
        $this->slugService = $this->createMock(BlogSlugService::class);
        $this->dispatcher = $this->createMock(EventDispatcher::class);

        $this->service = new BlogPostService(
            $this->postRepo,
            $this->revisionRepo,
            $this->slugHistoryRepo,
            $this->slugService,
            $this->dispatcher
        );
    }

    public function testCalculateReadingTime(): void
    {
        $shortText = 'Short content with few words.';
        self::assertSame(1, $this->service->calculateReadingTime($shortText));

        $words = implode(' ', array_fill(0, 450, 'word'));
        self::assertSame(3, $this->service->calculateReadingTime($words));
    }

    public function testCreatePostRequiresTitle(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->createPost(['title' => '   ', 'content' => 'Test'], 1);
    }

    public function testCreatePostSuccess(): void
    {
        $this->slugService->method('generateUniqueSlug')->willReturn('my-first-post');
        $this->postRepo->method('save')->willReturn(42);
        $this->revisionRepo->method('save')->willReturn(101);
        $this->postRepo->expects(self::once())->method('update');

        $post = $this->service->createPost([
            'title' => 'My First Post',
            'content' => 'Some rich content here',
            'excerpt' => 'Short excerpt',
            'category_ids' => [1, 2],
            'tag_ids' => [5],
            'media_ids' => [10],
        ], 1);

        self::assertSame('my-first-post', $post->getSlug());
        self::assertSame(BlogPostStatus::DRAFT, $post->getStatus());
        self::assertSame(101, $post->getCurrentRevisionId());
    }

    public function testUpdateDraftThrowsOptimisticLockExceptionOnVersionMismatch(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, null, null, 'old-slug', BlogPostStatus::DRAFT, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $currentRevision = new BlogPostRevision(10, 1, 1, 1, null, 'Old Title', null, 'Old Content', null, BlogReviewStatus::DRAFT, 2, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($currentRevision);

        $this->expectException(OptimisticLockException::class);

        $this->service->updateDraft(1, [
            'title' => 'New Title',
            'content' => 'New Content',
            'version' => 1,
        ], 1);
    }

    public function testUpdateDraftOnDraftUpdatesExistingRevision(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, null, null, 'my-slug', BlogPostStatus::DRAFT, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $currentRevision = new BlogPostRevision(10, 1, 1, 1, null, 'Draft Title', null, 'Draft Content', null, BlogReviewStatus::DRAFT, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($currentRevision);
        $this->revisionRepo->expects(self::once())->method('update');

        $rev = $this->service->updateDraft(1, [
            'title' => 'Updated Draft Title',
            'content' => 'Updated content',
            'version' => 1,
        ], 1);

        self::assertSame(10, $rev->getId());
    }

    public function testUpdateDraftOnPublishedBranchesWorkingRevision(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, 10, 10, 'published-slug', BlogPostStatus::PUBLISHED, 2, 'open', 50, '2026-01-01', '2026-01-01');
        $publishedRevision = new BlogPostRevision(10, 1, 1, 1, null, 'Pub Title', null, 'Pub Content', null, BlogReviewStatus::APPROVED, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($publishedRevision);
        $this->revisionRepo->method('save')->willReturn(11);
        $this->postRepo->expects(self::once())->method('update');

        $rev = $this->service->updateDraft(1, [
            'title' => 'New Working Edit',
            'content' => 'New Working Edit Content',
            'version' => 1,
        ], 1);

        self::assertSame(11, $rev->getId());
    }

    public function testSubmitForReviewTransitionsStatus(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, null, null, 'my-slug', BlogPostStatus::DRAFT, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $revision = new BlogPostRevision(10, 1, 1, 1, null, 'Title', null, 'Content', null, BlogReviewStatus::DRAFT, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($revision);
        $this->revisionRepo->expects(self::once())->method('update');

        $rev = $this->service->submitForReview(1, 'default');
        self::assertSame(BlogReviewStatus::REVIEW_PENDING, $rev->getStatus());
    }

    public function testPublishRevisionSetsStatusAndDates(): void
    {
        $post = new BlogPost(1, 'default', 1, 11, 10, 10, 'my-slug', BlogPostStatus::PUBLISHED, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $revision = new BlogPostRevision(11, 1, 2, 1, null, 'Working Title', null, 'Working Content', null, BlogReviewStatus::REVIEW_PENDING, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($revision);
        $this->slugService->method('generateUniqueSlug')->willReturn('working-title');
        $this->revisionRepo->expects(self::once())->method('update');
        $this->postRepo->expects(self::once())->method('update');

        $published = $this->service->publishRevision(1, 11, 99, 'default');
        self::assertSame(BlogPostStatus::PUBLISHED, $published->getStatus());
        self::assertSame(11, $published->getPublishedRevisionId());
        self::assertSame(BlogReviewStatus::APPROVED, $revision->getStatus());
    }

    public function testRejectRevisionUpdatesStatusAndFeedback(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, null, null, 'my-slug', BlogPostStatus::DRAFT, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $revision = new BlogPostRevision(10, 1, 1, 1, null, 'Title', null, 'Content', null, BlogReviewStatus::REVIEW_PENDING, 1, null, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($revision);
        $this->revisionRepo->expects(self::once())->method('update');

        $rev = $this->service->rejectRevision(1, 10, 'Please fix typos', 99, 'default');
        self::assertSame(BlogReviewStatus::REJECTED, $rev->getStatus());
        self::assertSame('Please fix typos', $rev->getFeedbackNote());
    }

    public function testTrashAndRestorePost(): void
    {
        $post = new BlogPost(1, 'default', 1, 10, 10, 10, 'my-slug', BlogPostStatus::PUBLISHED, 1, 'open', 0, '2026-01-01', '2026-01-01');

        $this->postRepo->method('findById')->willReturn($post);
        $this->postRepo->expects(self::exactly(2))->method('update')->willReturn(true);

        $trashed = $this->service->trashPost(1, 'default');
        self::assertTrue($trashed);
        self::assertSame(BlogPostStatus::TRASHED, $post->getStatus());

        $restored = $this->service->restorePost(1, 'default');
        self::assertTrue($restored);
        self::assertSame(BlogPostStatus::DRAFT, $post->getStatus());
    }

    public function testCreatePostWithAiGeneratedFlag(): void
    {
        $this->slugService->method('generateUniqueSlug')->willReturn('ai-generated-post');
        $this->postRepo->method('save')->willReturn(50);
        $this->revisionRepo->method('save')->will($this->returnCallback(function (BlogPostRevision $rev) {
            self::assertTrue($rev->isAiGenerated());
            return 201;
        }));
        $this->postRepo->expects(self::once())->method('update');

        $post = $this->service->createPost([
            'title' => 'AI Generated Post',
            'content' => 'Content written by AI',
            'is_ai_generated' => true,
        ], 1);

        self::assertSame(50, $post->getId());
    }

    public function testPublishRevisionWithAiGeneratedOverride(): void
    {
        $post = new BlogPost(1, 'default', 1, 12, 10, 10, 'my-slug', BlogPostStatus::PUBLISHED, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $revision = new BlogPostRevision(12, 1, 2, 1, null, 'Title', null, 'Content', null, BlogReviewStatus::REVIEW_PENDING, 1, null, '2026-01-01', '2026-01-01', null, false);

        $this->postRepo->method('findById')->willReturn($post);
        $this->revisionRepo->method('findById')->willReturn($revision);
        $this->slugService->method('generateUniqueSlug')->willReturn('title');
        $this->revisionRepo->expects(self::once())->method('update');
        $this->postRepo->expects(self::once())->method('update');

        $this->service->publishRevision(1, 12, 99, 'default', true);
        self::assertTrue($revision->isAiGenerated());
    }
}
