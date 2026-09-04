<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Notifications\DatabaseChannel;
use App\Notifications\MailChannel;
use App\Notifications\Notification;
use Tests\Fixtures\MailerFake;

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
        $mailer = new MailerFake();
        $channel = new MailChannel($mailer);
        $notification = new SampleTestNotification();

        $rawResult = $channel->sendRaw('user1@example.com', 'Test Subject', '<h1>Test Body</h1>');
        $this->assertTrue($rawResult);

        $notifResult = $channel->send((object)['id' => 42, 'email' => 'user42@example.com'], $notification);
        $this->assertTrue($notifResult);
        $this->assertCount(2, $mailer->messages);
    }

    public function testDatabaseChannelStoresNotificationEntity(): void
    {
        $channel = new DatabaseChannel(new \App\Infrastructure\Persistence\EntityManagerNotificationRepository($this->em));
        $notification = new SampleTestNotification();

        
        $entity1 = $channel->send(10, $notification);
        $this->assertTrue($entity1->user_id === 10, 'User ID should match');
        $this->assertTrue($entity1->type === SampleTestNotification::class, 'Type should be notification class');
        $this->assertTrue(str_contains($entity1->data, 'Welcome Notification'), 'Data should contain JSON body');

        
        $entity2 = $channel->send(20, 'SYSTEM_ALERT', ['message' => 'Maintenance scheduled']);
        $this->assertTrue($entity2->user_id === 20);
        $this->assertTrue($entity2->type === 'SYSTEM_ALERT');
        $this->assertTrue(str_contains($entity2->data, 'Maintenance scheduled'));
    }
}
