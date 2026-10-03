<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\Commands\AutoCloseInactiveThreadsCommand;
use App\Cqrs\Commands\AutoCloseInactiveThreadsHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Events\EventDispatcher;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;

final class AutoCloseInactiveThreadsTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerCategoryRepository $categoryRepo;
    private EventDispatcher $dispatcher;
    private AutoCloseInactiveThreadsHandler $handler;
    private Category $categoryWithAutoClose;
    private Category $categoryWithoutAutoClose;
    private User $user;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->categoryRepo = new EntityManagerCategoryRepository($this->em);
        $this->dispatcher = new EventDispatcher();
        $this->handler = new AutoCloseInactiveThreadsHandler(
            $this->threadRepo,
            $this->categoryRepo,
            $this->dispatcher
        );

        $this->user = new User();
        $this->user->username = 'autoclose_user';
        $this->user->email = 'autoclose@example.com';
        $this->user->password_hash = 'hash';
        $this->em->save($this->user);

        $this->categoryWithAutoClose = new Category();
        $this->categoryWithAutoClose->name = 'Auto Close Category';
        $this->categoryWithAutoClose->slug = 'auto-close-cat';
        $this->categoryWithAutoClose->auto_close_after_days = 30;
        $this->categoryRepo->save($this->categoryWithAutoClose);

        $this->categoryWithoutAutoClose = new Category();
        $this->categoryWithoutAutoClose->name = 'Permanent Category';
        $this->categoryWithoutAutoClose->slug = 'perm-cat';
        $this->categoryWithoutAutoClose->auto_close_after_days = 0;
        $this->categoryRepo->save($this->categoryWithoutAutoClose);
    }

    public function testAutoCloseLocksOldThreadsInConfiguredCategory(): void
    {
        $oldThread = new Thread();
        $oldThread->category_id = (int)$this->categoryWithAutoClose->id;
        $oldThread->user_id = (int)$this->user->id;
        $oldThread->title = 'Old Inactive Thread';
        $oldThread->slug = 'old-inactive-thread';
        $oldThread->created_at = date('Y-m-d H:i:s', time() - (45 * 86400));
        $oldThread->last_post_at = date('Y-m-d H:i:s', time() - (40 * 86400));
        $this->threadRepo->save($oldThread);

        $recentThread = new Thread();
        $recentThread->category_id = (int)$this->categoryWithAutoClose->id;
        $recentThread->user_id = (int)$this->user->id;
        $recentThread->title = 'Recent Active Thread';
        $recentThread->slug = 'recent-active-thread';
        $recentThread->created_at = date('Y-m-d H:i:s', time() - (10 * 86400));
        $recentThread->last_post_at = date('Y-m-d H:i:s', time() - (2 * 86400));
        $this->threadRepo->save($recentThread);

        $command = new AutoCloseInactiveThreadsCommand((int)$this->categoryWithAutoClose->id);
        $closedCount = $this->handler->handle($command);

        $this->assertSame(1, $closedCount);

        $reloadedOld = $this->threadRepo->find((int)$oldThread->id);
        $this->assertNotNull($reloadedOld);
        $this->assertTrue($reloadedOld->is_locked);
        $this->assertSame('inactivity', $reloadedOld->lock_reason);
        $this->assertNotNull($reloadedOld->locked_at);

        $reloadedRecent = $this->threadRepo->find((int)$recentThread->id);
        $this->assertNotNull($reloadedRecent);
        $this->assertFalse($reloadedRecent->is_locked);
    }

    public function testPinnedAndAlreadyLockedThreadsAreExemptFromAutoClose(): void
    {
        $pinnedOldThread = new Thread();
        $pinnedOldThread->category_id = (int)$this->categoryWithAutoClose->id;
        $pinnedOldThread->user_id = (int)$this->user->id;
        $pinnedOldThread->title = 'Pinned Old Thread';
        $pinnedOldThread->slug = 'pinned-old-thread';
        $pinnedOldThread->is_pinned = true;
        $pinnedOldThread->created_at = date('Y-m-d H:i:s', time() - (60 * 86400));
        $this->threadRepo->save($pinnedOldThread);

        $alreadyLockedThread = new Thread();
        $alreadyLockedThread->category_id = (int)$this->categoryWithAutoClose->id;
        $alreadyLockedThread->user_id = (int)$this->user->id;
        $alreadyLockedThread->title = 'Already Locked Thread';
        $alreadyLockedThread->slug = 'already-locked-thread';
        $alreadyLockedThread->is_locked = true;
        $alreadyLockedThread->lock_reason = 'moderator_action';
        $alreadyLockedThread->created_at = date('Y-m-d H:i:s', time() - (60 * 86400));
        $this->threadRepo->save($alreadyLockedThread);

        $command = new AutoCloseInactiveThreadsCommand((int)$this->categoryWithAutoClose->id);
        $closedCount = $this->handler->handle($command);

        $this->assertSame(0, $closedCount);

        $reloadedPinned = $this->threadRepo->find((int)$pinnedOldThread->id);
        $this->assertNotNull($reloadedPinned);
        $this->assertFalse($reloadedPinned->is_locked);

        $reloadedLocked = $this->threadRepo->find((int)$alreadyLockedThread->id);
        $this->assertNotNull($reloadedLocked);
        $this->assertSame('moderator_action', $reloadedLocked->lock_reason);
    }

    public function testCategoryWithZeroAutoCloseDaysDoesNotCloseThreads(): void
    {
        $oldThreadInZeroCat = new Thread();
        $oldThreadInZeroCat->category_id = (int)$this->categoryWithoutAutoClose->id;
        $oldThreadInZeroCat->user_id = (int)$this->user->id;
        $oldThreadInZeroCat->title = 'Old Thread In Zero Cat';
        $oldThreadInZeroCat->slug = 'old-thread-in-zero-cat';
        $oldThreadInZeroCat->created_at = date('Y-m-d H:i:s', time() - (100 * 86400));
        $this->threadRepo->save($oldThreadInZeroCat);

        $command = new AutoCloseInactiveThreadsCommand((int)$this->categoryWithoutAutoClose->id);
        $closedCount = $this->handler->handle($command);

        $this->assertSame(0, $closedCount);

        $reloaded = $this->threadRepo->find((int)$oldThreadInZeroCat->id);
        $this->assertNotNull($reloaded);
        $this->assertFalse($reloaded->is_locked);
    }
}
