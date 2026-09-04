<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Thread;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Notifications\Notification;
use App\Notifications\NotificationManager;
use App\Realtime\BroadcastManager;
use App\Search\SearchManager;
use App\Storage\LocalDriver;

class SampleThreadNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database', 'broadcast'];
    }

    public function toMail(object $notifiable): array
    {
        return ['subject' => 'New Thread Notification'];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['message' => 'New thread created'];
    }

    public function toBroadcast(object $notifiable): array
    {
        return ['event' => 'ThreadCreated', 'title' => 'Sample Title'];
    }
}

class SearchStorageNotificationsTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
    }

    public function testSearchSqlFallbackWhenMeiliOffline(): void
    {
        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = 1;
        $thread->title = 'Searching DDD Patterns';
        $thread->slug = 'searching-ddd-patterns';
        $this->em->persist($thread);
        $this->em->flush();

        $search = new SearchManager($this->em, 'http://invalid-host:9999');
        $hits = $search->search('threads', 'DDD');

        self::assertNotEmpty($hits);
    }

    public function testLocalDriverStorageAndHardening(): void
    {
        $storageDir = __DIR__ . '/../../storage/test_uploads';
        $driver = new LocalDriver($storageDir);

        $svgContent = '<svg><script>alert("xss")</script><rect/></svg>';
        $driver->put('test.svg', $svgContent);

        $savedContent = $driver->get('test.svg');
        self::assertStringNotContainsString('<script>', $savedContent);
    }

    public function testMultiChannelNotificationSend(): void
    {
        $notifiable = new \stdClass();
        $notifiable->id = 5;

        $manager = new NotificationManager(new EntityManagerNotificationRepository($this->em));
        $notification = new SampleThreadNotification();

        $manager->send($notifiable, $notification);
        self::assertNotEmpty($this->em->findAll(\App\Domain\Entities\NotificationEntity::class));
    }
}
