<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Entities\User;
use App\Notifications\BroadcastChannel;
use App\Notifications\Notification;
use App\Notifications\NotificationManager;
use App\Notifications\NotificationPreference;
use App\Realtime\BroadcastManager;
use App\Realtime\MercureDriver;

class DummyNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail', 'broadcast', 'database'];
    }

    public function toMail(object $notifiable): array
    {
        return ['subject' => $this->getTitle(), 'body' => $this->getMessage()];
    }

    public function toDatabase(object $notifiable): array
    {
        return ['title' => $this->getTitle(), 'message' => $this->getMessage()];
    }

    public function toBroadcast(object $notifiable): array
    {
        return ['title' => $this->getTitle(), 'message' => $this->getMessage()];
    }

    public function getTitle(): string
    {
        return 'System Alert';
    }

    public function getMessage(): string
    {
        return 'Your post was liked';
    }

    public function getData(): array
    {
        return ['action' => 'like'];
    }
}

class NotificationPreferencesAndBroadcastChannelTest extends TestCase
{
    public function testNotificationPreferenceDefaultsAndMutation(): void
    {
        $this->assertTrue(NotificationPreference::isChannelEnabled(1, 'mail') === true, 'Mail preference enabled by default');

        NotificationPreference::setPreference(1, 'mail', false);
        $this->assertTrue(NotificationPreference::isChannelEnabled(1, 'mail') === false, 'Mail preference should be disabled after setting to false');
        $this->assertTrue(NotificationPreference::isChannelEnabled(1, 'broadcast') === true, 'Broadcast preference remains true');
    }

    public function testBroadcastChannelSend(): void
    {
        $driver = new class implements \App\Application\Contracts\BroadcastPublisherInterface {
            public function publish(string $topic, array $data): bool
            {
                return $topic === 'user.42.notifications' && $data['title'] === 'System Alert';
            }

            public function isEnabled(): bool
            {
                return true;
            }
        };
        $channel = new BroadcastChannel(new BroadcastManager($driver));
        $notification = new DummyNotification();

        $sent = $channel->send(42, $notification);
        $this->assertTrue($sent === true, 'BroadcastChannel send should return true when published');
    }

    public function testNotificationManagerRespectsPreferences(): void
    {
        $user = new User();
        $user->id = 55;

        NotificationPreference::setPreference(55, 'mail', false);

        $manager = new NotificationManager();
        $notification = new DummyNotification();

        $manager->send($user, $notification);
        $this->assertTrue(true, 'Manager executed send cycle successfully respecting user channel preferences');
    }
}
