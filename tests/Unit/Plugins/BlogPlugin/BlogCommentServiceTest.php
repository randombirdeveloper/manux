<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\BlogPlugin;

use App\Events\EventDispatcher;
use App\Plugins\BlogPlugin\Application\Services\BlogCommentService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogComment;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Enums\BlogCommentStatus;
use App\Plugins\BlogPlugin\Domain\Enums\BlogPostStatus;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCommentRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class BlogCommentServiceTest extends TestCase
{
    private BlogCommentRepositoryInterface $commentRepo;
    private BlogPostRepositoryInterface $postRepo;
    private EventDispatcher $dispatcher;
    private BlogCommentService $service;

    protected function setUp(): void
    {
        $this->commentRepo = $this->createMock(BlogCommentRepositoryInterface::class);
        $this->postRepo = $this->createMock(BlogPostRepositoryInterface::class);
        $this->dispatcher = $this->createMock(EventDispatcher::class);
        $this->service = new BlogCommentService($this->commentRepo, $this->postRepo, $this->dispatcher);
    }

    public function testAddCommentRejectsHoneypotSpam(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->addComment(1, ['website_url' => 'http://spam.com', 'content' => 'Nice!']);
    }

    public function testAddCommentRejectsWhenCommentsClosed(): void
    {
        $post = new BlogPost(1, 'default', 1, 1, null, null, 'slug', BlogPostStatus::PUBLISHED, 1, 'closed', 0, '2026-01-01', '2026-01-01');
        $this->postRepo->method('findById')->with(1)->willReturn($post);

        $this->expectException(InvalidArgumentException::class);
        $this->service->addComment(1, ['content' => 'Hello!'], 2);
    }

    public function testAddCommentValidatesGuestEmail(): void
    {
        $post = new BlogPost(1, 'default', 1, 1, null, null, 'slug', BlogPostStatus::PUBLISHED, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $this->postRepo->method('findById')->with(1)->willReturn($post);

        $this->expectException(InvalidArgumentException::class);
        $this->service->addComment(1, [
            'guest_name' => 'Guest User',
            'guest_email' => 'invalid-email',
            'content' => 'Hello!',
        ], null);
    }

    public function testAddCommentSuccess(): void
    {
        $post = new BlogPost(1, 'default', 1, 1, null, null, 'slug', BlogPostStatus::PUBLISHED, 1, 'open', 0, '2026-01-01', '2026-01-01');
        $this->postRepo->method('findById')->with(1)->willReturn($post);
        $this->commentRepo->method('save')->willReturn(42);

        $comment = $this->service->addComment(1, [
            'content' => 'Great article!',
        ], 5, '127.0.0.1', 'Mozilla/5.0');

        self::assertSame(42, $comment->getId());
        self::assertSame(BlogCommentStatus::APPROVED, $comment->getStatus());
        self::assertSame(5, $comment->getUserId());
    }

    public function testGetTreeMasksGuestEmailsForNonModerators(): void
    {
        $comment = new BlogComment(1, 'default', 1, null, null, 'Guest', 'john.doe@example.com', 'Text', BlogCommentStatus::APPROVED, null, null, '2026-01-01', '2026-01-01');

        $this->commentRepo->method('getTreeByPostId')->willReturn([$comment]);

        $tree = $this->service->getTreeForPost(1, 'default', false);
        self::assertCount(1, $tree);
        self::assertNull($tree[0]->getGuestEmail());
    }
}
