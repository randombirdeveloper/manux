<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Core\Container;
use App\Database\Connection;
use App\Plugins\BlogPlugin\Application\Services\BlogPostService;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogReviewStatus;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use PHPUnit\Framework\TestCase;

final class BlogAuthorFlowTest extends TestCase
{
    private BlogPostService $postService;

    protected function setUp(): void
    {
        $container = Container::getInstance();
        $provider = new BlogPluginServiceProvider();
        $provider->register($container);

        $conn = app(Connection::class);
        $migration = new CreateBlogTablesMigration();
        $migration->up($conn->getPdo());

        $this->postService = app(BlogPostService::class);
    }

    public function testAuthorDraftAndRevisionWorkflow(): void
    {
        $post = $this->postService->createPost([
            'title' => 'Author Workflow Test',
            'content' => 'Initial draft content.',
        ], 1);

        self::assertSame(BlogPostStatus::DRAFT, $post->getStatus());
        $initialRevId = $post->getCurrentRevisionId();
        self::assertNotNull($initialRevId);

        $updatedRev = $this->postService->updateDraft((int)$post->getId(), [
            'title' => 'Author Workflow Test (Updated)',
            'content' => 'Updated draft content with extra details.',
            'version' => 1,
        ], 1);

        self::assertSame($initialRevId, $updatedRev->getId());
        self::assertSame(2, $updatedRev->getVersion());

        $pendingRev = $this->postService->submitForReview((int)$post->getId());
        self::assertSame(BlogReviewStatus::REVIEW_PENDING, $pendingRev->getStatus());

        $rejectedRev = $this->postService->rejectRevision((int)$post->getId(), (int)$pendingRev->getId(), 'Please expand conclusion.', 99);
        self::assertSame(BlogReviewStatus::REJECTED, $rejectedRev->getStatus());
        self::assertSame('Please expand conclusion.', $rejectedRev->getFeedbackNote());

        $reDraftRev = $this->postService->updateDraft((int)$post->getId(), [
            'title' => 'Author Workflow Test (Expanded)',
            'content' => 'Updated draft content with full conclusion.',
            'version' => 2,
        ], 1);

        $reSubmittedRev = $this->postService->submitForReview((int)$post->getId());
        self::assertSame(BlogReviewStatus::REVIEW_PENDING, $reSubmittedRev->getStatus());

        $publishedPost = $this->postService->publishRevision((int)$post->getId(), (int)$reSubmittedRev->getId(), 99);
        self::assertSame(BlogPostStatus::PUBLISHED, $publishedPost->getStatus());

        $workingRev = $this->postService->updateDraft((int)$post->getId(), [
            'title' => 'Author Workflow Test (Live Edit)',
            'content' => 'Live edit creating new working branch.',
        ], 1);

        self::assertNotSame($initialRevId, $workingRev->getId());
        self::assertSame(2, $workingRev->getRevisionNumber());
        self::assertSame(BlogReviewStatus::DRAFT, $workingRev->getStatus());

        $trashed = $this->postService->trashPost((int)$post->getId());
        self::assertTrue($trashed);

        $restored = $this->postService->restorePost((int)$post->getId());
        self::assertTrue($restored);
    }
}
