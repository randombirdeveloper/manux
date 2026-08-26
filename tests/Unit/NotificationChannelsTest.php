<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Notifications\DatabaseChannel;
use App\Notifications\MailChannel;
use App\Notifications\Notification;

class SampleTestNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): array
    {
        return [
            'subject' => 'Welcome User ' . $notifiable->id,
            'body' => '<p>Welcome to our platform!</p>',
        ];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Welcome Notification',
            'action_url' => '/dashboard',
        ];
    }

    public function toBroadcast(object $notifiable): array
    {
        return ['title' => 'Welcome'];
    }
}

final class NotificationChannelsTest extends TestCase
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

    public function testMailChannelSendsRawAndNotification(): void
    {
        $channel = new MailChannel();
        $notification = new SampleTestNotification();

        // sendRaw
        @$rawResult = $channel->sendRaw('user1@example.com', 'Test Subject', '<h1>Test Body</h1>');
        assert(is_bool($rawResult), 'sendRaw should return boolean');

        // send via Notification
        @$notifResult = $channel->send(42, $notification);
        assert(is_bool($notifResult), 'send should return boolean');
    }

    public function testDatabaseChannelStoresNotificationEntity(): void
    {
        $channel = new DatabaseChannel($this->em);
        $notification = new SampleTestNotification();

        // 1. Send with Notification object
        $entity1 = $channel->send(10, $notification);
        assert($entity1->user_id === 10, 'User ID should match');
        assert($entity1->type === SampleTestNotification::class, 'Type should be notification class');
        assert(str_contains($entity1->data, 'Welcome Notification'), 'Data should contain JSON body');

        // 2. Send with string type and array data
        $entity2 = $channel->send(20, 'SYSTEM_ALERT', ['message' => 'Maintenance scheduled']);
        assert($entity2->user_id === 20);
        assert($entity2->type === 'SYSTEM_ALERT');
        assert(str_contains($entity2->data, 'Maintenance scheduled'));
    }
}
