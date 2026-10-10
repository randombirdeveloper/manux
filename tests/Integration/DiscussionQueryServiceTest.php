<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Domain\Enums\AttachmentStatus;
use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Plugins\AttachmentPlugin\Entities\Attachment;
use App\Services\DiscussionQueryService;
use PHPUnit\Framework\TestCase;

final class DiscussionQueryServiceTest extends TestCase
{
    private EntityManager $em;
    private DiscussionQueryService $service;
    private User $user1;
    private User $user2;
    private Category $category;
    private ThreadPrefix $prefix;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);

        $this->user1 = new User([
            'username' => 'alice',
            'email' => 'alice@example.com',
            'password_hash' => password_hash('secret', PASSWORD_BCRYPT),
        ]);
        $this->em->save($this->user1);

        $this->user2 = new User([
            'username' => 'bob',
            'email' => 'bob@example.com',
            'password_hash' => password_hash('secret', PASSWORD_BCRYPT),
        ]);
        $this->em->save($this->user2);

        $this->category = new Category();
        $this->category->name = 'General';
        $this->category->slug = 'general';
        $this->category->description = 'General discussions';
        $this->category->is_active = true;
        $this->em->save($this->category);

        $this->prefix = new ThreadPrefix();
        $this->prefix->name = 'Help';
        $this->prefix->slug = 'help';
        $this->prefix->bg_color = '#3b82f6';
        $this->prefix->text_color = '#ffffff';
        $this->em->save($this->prefix);

        $repo = new EntityManagerThreadRepository($this->em);
        $this->service = new DiscussionQueryService(
            entityStore: $this->em,
            threads: $repo
        );
    }

    public function testDefaultActivitySortingWithPinnedFirst(): void
    {
        $t1 = new Thread([
            'title' => 'Thread 1',
            'slug' => 'thread-1',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'is_pinned' => false,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
            'last_post_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($t1);

        $t2 = new Thread([
            'title' => 'Thread 2',
            'slug' => 'thread-2',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'is_pinned' => false,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-02 12:00:00',
            'last_post_at' => '2026-01-02 12:00:00',
        ]);
        $this->em->save($t2);

        $t3 = new Thread([
            'title' => 'Thread 3 Pinned',
            'slug' => 'thread-3-pinned',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'is_pinned' => true,
            'created_at' => '2026-01-01 08:00:00',
            'updated_at' => '2026-01-01 08:00:00',
            'last_post_at' => '2026-01-01 08:00:00',
        ]);
        $this->em->save($t3);

        $result = $this->service->query(['sort' => 'activity']);

        self::assertSame(3, $result->total);
        self::assertCount(3, $result->threads);
        self::assertSame((int)$t3->id, (int)$result->threads[0]->id);
        self::assertSame((int)$t2->id, (int)$result->threads[1]->id);
        self::assertSame((int)$t1->id, (int)$result->threads[2]->id);
    }

    public function testSortNewestAndOldest(): void
    {
        $t1 = new Thread([
            'title' => 'Older Thread',
            'slug' => 'older-thread',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($t1);

        $t2 = new Thread([
            'title' => 'Newer Thread',
            'slug' => 'newer-thread',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-05 10:00:00',
            'updated_at' => '2026-01-05 10:00:00',
        ]);
        $this->em->save($t2);

        $resNewest = $this->service->query(['sort' => 'newest']);
        self::assertSame((int)$t2->id, (int)$resNewest->threads[0]->id);
        self::assertSame((int)$t1->id, (int)$resNewest->threads[1]->id);

        $resOldest = $this->service->query(['sort' => 'oldest']);
        self::assertSame((int)$t1->id, (int)$resOldest->threads[0]->id);
        self::assertSame((int)$t2->id, (int)$resOldest->threads[1]->id);
    }

    public function testSortViewsAndReplies(): void
    {
        $t1 = new Thread([
            'title' => 'Low Views High Replies',
            'slug' => 'low-views',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'views' => 10,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($t1);

        $t2 = new Thread([
            'title' => 'High Views Low Replies',
            'slug' => 'high-views',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'views' => 500,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($t2);

        $p1 = new Post([
            'thread_id' => (int)$t1->id,
            'user_id' => (int)$this->user1->id,
            'content' => 'First post',
            'created_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($p1);
        $p2 = new Post([
            'thread_id' => (int)$t1->id,
            'user_id' => (int)$this->user2->id,
            'content' => 'Reply 1',
            'created_at' => '2026-01-01 11:00:00',
        ]);
        $this->em->save($p2);
        $p3 = new Post([
            'thread_id' => (int)$t1->id,
            'user_id' => (int)$this->user2->id,
            'content' => 'Reply 2',
            'created_at' => '2026-01-01 12:00:00',
        ]);
        $this->em->save($p3);

        $resViews = $this->service->query(['sort' => 'views']);
        self::assertSame((int)$t2->id, (int)$resViews->threads[0]->id);
        self::assertSame((int)$t1->id, (int)$resViews->threads[1]->id);

        $resReplies = $this->service->query(['sort' => 'replies']);
        self::assertSame((int)$t1->id, (int)$resReplies->threads[0]->id);
        self::assertSame((int)$t2->id, (int)$resReplies->threads[1]->id);
    }

    public function testStatusFilterLockedAndUnlocked(): void
    {
        $tLocked = new Thread([
            'title' => 'Locked Topic',
            'slug' => 'locked-topic',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'is_locked' => true,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tLocked);

        $tUnlocked = new Thread([
            'title' => 'Unlocked Topic',
            'slug' => 'unlocked-topic',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'is_locked' => false,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tUnlocked);

        $resLocked = $this->service->query(['status' => 'locked']);
        self::assertSame(1, $resLocked->total);
        self::assertSame((int)$tLocked->id, (int)$resLocked->threads[0]->id);

        $resUnlocked = $this->service->query(['status' => 'unlocked']);
        self::assertSame(1, $resUnlocked->total);
        self::assertSame((int)$tUnlocked->id, (int)$resUnlocked->threads[0]->id);
    }

    public function testStatusFilterSolvedAndUnsolved(): void
    {
        $tSolved = new Thread([
            'title' => 'Solved Topic',
            'slug' => 'solved-topic',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tSolved);

        $pSolved = new Post([
            'thread_id' => (int)$tSolved->id,
            'user_id' => (int)$this->user2->id,
            'content' => 'Solution content',
            'is_solution' => true,
            'created_at' => '2026-01-01 11:00:00',
        ]);
        $this->em->save($pSolved);

        $tUnsolved = new Thread([
            'title' => 'Unsolved Topic',
            'slug' => 'unsolved-topic',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tUnsolved);

        $pNormal = new Post([
            'thread_id' => (int)$tUnsolved->id,
            'user_id' => (int)$this->user1->id,
            'content' => 'Normal post',
            'is_solution' => false,
            'created_at' => '2026-01-01 11:00:00',
        ]);
        $this->em->save($pNormal);

        $resSolved = $this->service->query(['status' => 'solved']);
        self::assertSame(1, $resSolved->total);
        self::assertSame((int)$tSolved->id, (int)$resSolved->threads[0]->id);

        $resUnsolved = $this->service->query(['status' => 'unsolved']);
        self::assertSame(1, $resUnsolved->total);
        self::assertSame((int)$tUnsolved->id, (int)$resUnsolved->threads[0]->id);
    }

    public function testFilterUnanswered(): void
    {
        $tOnlyOp = new Thread([
            'title' => 'No Replies',
            'slug' => 'no-replies',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tOnlyOp);
        $pOp = new Post([
            'thread_id' => (int)$tOnlyOp->id,
            'user_id' => (int)$this->user1->id,
            'content' => 'Original post',
            'created_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($pOp);

        $tWithReply = new Thread([
            'title' => 'Has Replies',
            'slug' => 'has-replies',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tWithReply);
        $pOp2 = new Post([
            'thread_id' => (int)$tWithReply->id,
            'user_id' => (int)$this->user1->id,
            'content' => 'Original post 2',
            'created_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($pOp2);
        $pReply = new Post([
            'thread_id' => (int)$tWithReply->id,
            'user_id' => (int)$this->user2->id,
            'content' => 'First reply',
            'created_at' => '2026-01-01 11:00:00',
        ]);
        $this->em->save($pReply);

        $res = $this->service->query(['unanswered' => '1']);
        self::assertSame(1, $res->total);
        self::assertSame((int)$tOnlyOp->id, (int)$res->threads[0]->id);
    }

    public function testFilterHasAttachments(): void
    {
        $tWithAtt = new Thread([
            'title' => 'Thread with file',
            'slug' => 'thread-with-file',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tWithAtt);

        $tWithoutAtt = new Thread([
            'title' => 'Thread without file',
            'slug' => 'thread-without-file',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 10:00:00',
            'updated_at' => '2026-01-01 10:00:00',
        ]);
        $this->em->save($tWithoutAtt);

        $pdo = $this->em->getConnection()->getPdo();
        $pdo->exec(sprintf(
            "INSERT INTO attachments (thread_id, user_id, file_name, file_path, file_size, mime_type, file_hash, status, created_at) VALUES (%d, %d, 'doc.pdf', 'uploads/doc.pdf', 1024, 'application/pdf', 'h1', '%s', '2026-01-01 10:00:00')",
            (int)$tWithAtt->id,
            (int)$this->user1->id,
            AttachmentStatus::ACTIVE->value
        ));

        $res = $this->service->query(['has_attachments' => '1']);
        self::assertSame(1, $res->total);
        self::assertSame((int)$tWithAtt->id, (int)$res->threads[0]->id);
    }

    public function testFilterMineAndDateRange(): void
    {
        $t1 = new Thread([
            'title' => 'Mine in Range',
            'slug' => 'mine-in-range',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-05-15 12:00:00',
            'updated_at' => '2026-05-15 12:00:00',
        ]);
        $this->em->save($t1);

        $t2 = new Thread([
            'title' => 'Other User in Range',
            'slug' => 'other-in-range',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user2->id,
            'created_at' => '2026-05-15 12:00:00',
            'updated_at' => '2026-05-15 12:00:00',
        ]);
        $this->em->save($t2);

        $t3 = new Thread([
            'title' => 'Mine Out of Range',
            'slug' => 'mine-out-of-range',
            'category_id' => (int)$this->category->id,
            'user_id' => (int)$this->user1->id,
            'created_at' => '2026-01-01 12:00:00',
            'updated_at' => '2026-01-01 12:00:00',
        ]);
        $this->em->save($t3);

        $resMine = $this->service->query(
            queryParams: ['mine' => '1'],
            currentUserId: (int)$this->user1->id
        );
        self::assertSame(2, $resMine->total);

        $resDate = $this->service->query(
            queryParams: [
                'mine' => '1',
                'date_from' => '2026-05-01',
                'date_to' => '2026-05-31',
            ],
            currentUserId: (int)$this->user1->id
        );
        self::assertSame(1, $resDate->total);
        self::assertSame((int)$t1->id, (int)$resDate->threads[0]->id);
    }

    public function testPaginationCalculations(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $t = new Thread([
                'title' => "Batch Thread {$i}",
                'slug' => "batch-thread-{$i}",
                'category_id' => (int)$this->category->id,
                'user_id' => (int)$this->user1->id,
                'created_at' => sprintf('2026-01-%02d 10:00:00', $i),
                'updated_at' => sprintf('2026-01-%02d 10:00:00', $i),
            ]);
            $this->em->save($t);
        }

        $resPage1 = $this->service->query(['page' => '1'], perPage: 5);
        self::assertSame(15, $resPage1->total);
        self::assertSame(1, $resPage1->page);
        self::assertSame(5, $resPage1->perPage);
        self::assertSame(3, $resPage1->totalPages);
        self::assertSame(0, $resPage1->offset);
        self::assertCount(5, $resPage1->threads);

        $resPage2 = $this->service->query(['page' => '2'], perPage: 5);
        self::assertSame(2, $resPage2->page);
        self::assertSame(5, $resPage2->offset);
        self::assertCount(5, $resPage2->threads);

        $paginationArray = $resPage2->toPaginationArray();
        self::assertSame(2, $paginationArray['page']);
        self::assertSame(5, $paginationArray['perPage']);
        self::assertSame(15, $paginationArray['total']);
        self::assertSame(3, $paginationArray['totalPages']);
    }
}
