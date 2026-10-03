<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\PublishScheduledContentCommand;
use App\Cqrs\Commands\PublishScheduledContentHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Announcement;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Events\EventDispatcher;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseAnnouncementRepository;
use PHPUnit\Framework\TestCase;

final class ScheduledPublicationTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerPostRepository $postRepo;
    private DatabaseAnnouncementRepository $announcementRepo;
    private EventDispatcher $dispatcher;
    private Category $category;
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
        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->announcementRepo = new DatabaseAnnouncementRepository($this->em);
        $this->dispatcher = new EventDispatcher();

        $this->user = new User();
        $this->user->username = 'scheduled_author';
        $this->user->email = 'scheduled@example.com';
        $this->user->password_hash = 'hash';
        $this->em->save($this->user);

        $this->category = new Category();
        $this->category->name = 'Scheduled Category';
        $this->category->slug = 'scheduled-cat';
        $this->em->save($this->category);
    }

    public function testCreateThreadWithFuturePublishAtSetsScheduledStatus(): void
    {
        $createHandler = new CreateThreadHandler(
            $this->threadRepo,
            null,
            null,
            $this->postRepo
        );

        $futureDate = date('Y-m-d H:i:s', time() + 3600);
        $command = new CreateThreadCommand(
            (int)$this->category->id,
            (int)$this->user->id,
            'Future Scheduled Thread',
            'This is scheduled content that should be hidden until published.',
            null,
            null,
            false,
            null,
            null,
            $futureDate
        );

        $thread = $createHandler->handle($command);

        $this->assertSame('scheduled', $thread->publication_status);
        $this->assertSame($futureDate, $thread->publish_at);
        $this->assertNull($thread->published_at);
    }

    public function testPublishScheduledContentPublishesDueThreadsAndAnnouncements(): void
    {
        $pastDate = date('Y-m-d H:i:s', time() - 60);

        $dueThread = new Thread();
        $dueThread->category_id = (int)$this->category->id;
        $dueThread->user_id = (int)$this->user->id;
        $dueThread->title = 'Due Scheduled Thread';
        $dueThread->slug = 'due-scheduled-thread';
        $dueThread->publication_status = 'scheduled';
        $dueThread->publish_at = $pastDate;
        $this->threadRepo->save($dueThread);

        $futureDate = date('Y-m-d H:i:s', time() + 7200);
        $futureThread = new Thread();
        $futureThread->category_id = (int)$this->category->id;
        $futureThread->user_id = (int)$this->user->id;
        $futureThread->title = 'Far Future Thread';
        $futureThread->slug = 'far-future-thread';
        $futureThread->publication_status = 'scheduled';
        $futureThread->publish_at = $futureDate;
        $this->threadRepo->save($futureThread);

        $dueAnnouncement = new Announcement();
        $dueAnnouncement->title = 'Due Announcement';
        $dueAnnouncement->content = 'Announcement content';
        $dueAnnouncement->publication_status = 'scheduled';
        $dueAnnouncement->publish_at = $pastDate;
        $dueAnnouncement->is_active = 0;
        $this->em->save($dueAnnouncement);

        $handler = new PublishScheduledContentHandler(
            $this->threadRepo,
            $this->announcementRepo,
            $this->dispatcher
        );

        $result = $handler->handle(new PublishScheduledContentCommand());

        $this->assertSame(1, $result['threads_published']);
        $this->assertSame(1, $result['announcements_published']);

        $reloadedDueThread = $this->threadRepo->find((int)$dueThread->id);
        $this->assertNotNull($reloadedDueThread);
        $this->assertSame('published', $reloadedDueThread->publication_status);
        $this->assertNotNull($reloadedDueThread->published_at);

        $reloadedFutureThread = $this->threadRepo->find((int)$futureThread->id);
        $this->assertNotNull($reloadedFutureThread);
        $this->assertSame('scheduled', $reloadedFutureThread->publication_status);
        $this->assertNull($reloadedFutureThread->published_at);

        $reloadedDueAnnouncement = $this->announcementRepo->find((int)$dueAnnouncement->id);
        $this->assertInstanceOf(Announcement::class, $reloadedDueAnnouncement);
        $this->assertSame('published', $reloadedDueAnnouncement->publication_status);
        $this->assertSame(1, (int)$reloadedDueAnnouncement->is_active);
    }
}
