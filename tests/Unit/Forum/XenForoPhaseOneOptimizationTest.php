<?php

declare(strict_types=1);

namespace Tests\Unit\Forum;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadRedirect;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\I18n\Translator;
use App\Modules\Forum\Application\Service\ReadMarkingService;
use App\Modules\Forum\Application\Service\ThreadDenormalizationService;
use App\Modules\Forum\Application\Service\ThreadTypeAndFieldService;
use App\Modules\Forum\Application\Service\ThreadViewBufferService;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface;
use App\Modules\Moderation\Application\Service\InlineModerationService;
use App\Services\ThreadListEnricher;
use PHPUnit\Framework\TestCase;

final class XenForoPhaseOneOptimizationTest extends TestCase
{
    public function testReadMarkingServiceHandlesCutoffThreadAndCategoryReadState(): void
    {
        $service = new ReadMarkingService(null, 30);

        $oldThread = new Thread([
            'id' => 1,
            'category_id' => 10,
            'title' => 'Old Thread',
            'last_post_at' => gmdate('Y-m-d H:i:s', time() - (40 * 86400)),
        ]);
        $recentUnreadThread = new Thread([
            'id' => 2,
            'category_id' => 10,
            'title' => 'Recent Unread Thread',
            'last_post_id' => 100,
            'last_post_at' => gmdate('Y-m-d H:i:s', time() - 3600),
        ]);
        $recentCategoryReadThread = new Thread([
            'id' => 3,
            'category_id' => 20,
            'title' => 'Category Read Thread',
            'last_post_at' => gmdate('Y-m-d H:i:s', time() - 7200),
        ]);

        $this->assertFalse($service->isThreadUnread(5, $oldThread));
        $this->assertTrue($service->isThreadUnread(5, $recentUnreadThread));

        $service->markThreadRead(5, 2, 100, gmdate('Y-m-d H:i:s'));
        $this->assertFalse($service->isThreadUnread(5, $recentUnreadThread));

        $service->markCategoryRead(5, 20, gmdate('Y-m-d H:i:s', time() - 1800));
        $this->assertFalse($service->isThreadUnread(5, $recentCategoryReadThread));

        $newerThreadInCat20 = new Thread([
            'id' => 4,
            'category_id' => 20,
            'title' => 'Newer Thread',
            'last_post_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $unreadMap = $service->getUnreadThreadMap(5, [
            $oldThread,
            $recentUnreadThread,
            $recentCategoryReadThread,
            $newerThreadInCat20,
        ]);

        $this->assertFalse($unreadMap[1]);
        $this->assertFalse($unreadMap[2]);
        $this->assertFalse($unreadMap[3]);
        $this->assertTrue($unreadMap[4]);
    }

    public function testResolveFirstUnreadPostIdReturnsNextUnreadOrLastPost(): void
    {
        $service = new ReadMarkingService(null, 30);

        $p1 = new Post(['id' => 101, 'thread_id' => 50, 'user_id' => 1, 'content' => 'First', 'created_at' => '2026-10-14 10:00:00']);
        $p2 = new Post(['id' => 102, 'thread_id' => 50, 'user_id' => 2, 'content' => 'Second', 'created_at' => '2026-10-14 10:05:00']);
        $p3 = new Post(['id' => 103, 'thread_id' => 50, 'user_id' => 3, 'content' => 'Third', 'created_at' => '2026-10-14 10:10:00']);
        $posts = [$p1, $p2, $p3];

        $service->markThreadRead(7, 50, 101, '2026-10-14 10:01:00');
        $this->assertSame(102, $service->resolveFirstUnreadPostId(7, 50, $posts));

        $service->markThreadRead(7, 50, 103, '2026-10-14 10:15:00');
        $this->assertSame(103, $service->resolveFirstUnreadPostId(7, 50, $posts));
    }

    public function testThreadViewBufferRecordsAndFlushesViewsIntoThreads(): void
    {
        $t1 = new Thread(['id' => 10, 'category_id' => 1, 'user_id' => 1, 'title' => 'T1', 'slug' => 't1', 'views' => 5]);
        $t2 = new Thread(['id' => 11, 'category_id' => 1, 'user_id' => 1, 'title' => 'T2', 'slug' => 't2', 'views' => 20]);

        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadsRepo->method('find')->willReturnCallback(static fn (int $id) => $id === 10 ? $t1 : ($id === 11 ? $t2 : null));

        $buffer = new ThreadViewBufferService($threadsRepo);
        $handler = new \App\Cqrs\Commands\RecordThreadViewHandler($threadsRepo, null, $buffer);
        $handler->handle(new \App\Cqrs\Commands\RecordThreadViewCommand(10, $t1));
        $buffer->recordView(10, 2);
        $buffer->recordView(11);

        $this->assertSame(3, $buffer->getBufferedDelta(10));
        $this->assertSame(1, $buffer->getBufferedDelta(11));

        $updatedThreads = $buffer->flush();
        $this->assertSame(2, $updatedThreads);
        $this->assertSame(0, $buffer->getBufferedDelta(10));

        $this->assertSame(9, $t1->views);
        $this->assertSame(21, $t2->views);
        $this->assertSame(\App\Modules\Discovery\Domain\Enums\FeedSortMode::FOR_YOU, \App\Modules\Discovery\Domain\Enums\FeedSortMode::fromOrDefault('invalid'));
        $this->assertSame(\App\Modules\Discovery\Domain\Enums\FeedSourceType::ALL, \App\Modules\Discovery\Domain\Enums\FeedSourceType::fromOrDefault('invalid'));
    }

    public function testThreadDenormalizationAndPositionPagination(): void
    {
        $cat = new Category(['id' => 5, 'name' => 'General', 'slug' => 'general']);
        $thread = new Thread([
            'id' => 77,
            'category_id' => 5,
            'user_id' => 1,
            'title' => 'Denorm Test',
            'slug' => 'denorm-test',
            'created_at' => '2026-10-14 12:00:00',
        ]);

        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $postsRepo = $this->createMock(PostRepositoryInterface::class);
        $catsRepo = $this->createMock(CategoryRepositoryInterface::class);

        $denorm = new ThreadDenormalizationService($threadsRepo, $postsRepo, $catsRepo);

        $post1 = new Post([
            'id' => 501,
            'thread_id' => 77,
            'user_id' => 1,
            'content' => 'OP',
            'created_at' => '2026-10-14 12:00:00',
        ]);
        $denorm->onPostPublished($thread, $post1, $cat, 'alice');

        $post2 = new Post([
            'id' => 502,
            'thread_id' => 77,
            'user_id' => 2,
            'content' => 'Reply 1',
            'is_solution' => true,
            'created_at' => '2026-10-14 12:05:00',
        ]);
        $denorm->onPostPublished($thread, $post2, $cat, 'bob');

        $this->assertSame(1, $thread->reply_count);
        $this->assertSame(501, $thread->first_post_id);
        $this->assertSame(502, $thread->last_post_id);
        $this->assertSame(2, $thread->last_post_user_id);
        $this->assertSame('bob', $thread->last_post_username);
        $this->assertTrue($thread->is_solved);

        $this->assertSame(2, $cat->posts_count);
        $this->assertSame(77, $cat->last_thread_id);
        $this->assertSame(502, $cat->last_post_id);
        $this->assertSame('bob', $cat->last_post_username);

        $denorm->rebuildThreadAndPostPositions($thread, [$post1, $post2]);
        $this->assertSame(0, $post1->position);
        $this->assertSame(1, $post2->position);

        $pagePosts = $denorm->findPostsByPositionRange(77, 2, 1, [$post1, $post2]);
        $this->assertCount(1, $pagePosts);
        $this->assertSame(502, $pagePosts[0]->id);
    }

    public function testThreadListEnricherSkipsPostQueriesWhenDenormalized(): void
    {
        $denormThread = new Thread([
            'id' => 99,
            'category_id' => 1,
            'user_id' => 1,
            'title' => 'Fast Thread',
            'slug' => 'fast-thread',
            'reply_count' => 14,
            'is_solved' => true,
            'last_post_id' => 999,
            'last_post_user_id' => 42,
            'last_post_username' => 'turbo_user',
            'last_post_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $postsRepo = $this->createMock(PostRepositoryInterface::class);
        $postsRepo->expects($this->never())->method('getReplyCountsForThreads');
        $postsRepo->expects($this->never())->method('getLastPostsForThreads');

        $readMarking = new ReadMarkingService(null, 30);
        $translator = new Translator('en');

        $views = ThreadListEnricher::enrich(
            [$denormThread],
            $translator,
            null,
            null,
            $postsRepo,
            null,
            $readMarking,
            10
        );

        $this->assertCount(1, $views);
        $this->assertSame(14, $views[0]->replyCount);
        $this->assertSame('turbo_user', $views[0]->lastPostAuthor);
        $this->assertSame(42, $views[0]->lastPostAuthorId);
        $this->assertSame(999, $views[0]->lastPostId);
        $this->assertTrue($views[0]->isSolved);
        $this->assertTrue($views[0]->isUnread);
    }

    public function testInlineModerationMergeThreadsPersistsThreadRedirect(): void
    {
        $target = new Thread(['id' => 1, 'category_id' => 1, 'user_id' => 1, 'title' => 'Target', 'slug' => 'target', 'views' => 10]);
        $source = new Thread(['id' => 2, 'category_id' => 1, 'user_id' => 2, 'title' => 'Source', 'slug' => 'source', 'views' => 5]);

        $threadsRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadsRepo->method('find')->willReturnCallback(static fn (int $id) => $id === 1 ? $target : ($id === 2 ? $source : null));
        $threadsRepo->method('findBy')->willReturn([$target, $source]);

        $postsRepo = $this->createMock(PostRepositoryInterface::class);
        $postsRepo->method('findBy')->willReturn([]);

        $savedRedirects = [];
        $redirectsRepo = $this->createMock(ThreadRedirectRepositoryInterface::class);
        $redirectsRepo->expects($this->once())
            ->method('save')
            ->willReturnCallback(static function (ThreadRedirect $redirect) use (&$savedRedirects): void {
                $savedRedirects[] = $redirect;
            });

        $service = new InlineModerationService($threadsRepo, $postsRepo, null, $redirectsRepo);
        $result = $service->mergeThreads(99, [2], 1, true);

        $this->assertSame([2], $result['merged_source_ids']);
        $this->assertCount(1, $savedRedirects);
        $this->assertSame(2, $savedRedirects[0]->source_thread_id);
        $this->assertSame(1, $savedRedirects[0]->target_thread_id);
        $this->assertSame('merge', $savedRedirects[0]->reason);
    }

    public function testThreadTypeAndFieldServiceUsesLocalizedBadgeLabels(): void
    {
        $svc = new ThreadTypeAndFieldService();
        $questionThread = new Thread(['id' => 1, 'thread_type' => 'question', 'is_solved' => true]);
        $html = $svc->renderThreadTypeBadgeHtml($questionThread, 'en');
        $this->assertStringContainsString('badge--success', $html);
        $this->assertStringContainsString('data-thread-type=\'question\'', $html);
    }
}
