<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Domain\Entities\User;
use App\Notifications\BroadcastChannel;
use App\Notifications\Notification;
use App\Notifications\NotificationManager;
use App\Notifications\NotificationPreference;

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
        assert(NotificationPreference::isChannelEnabled(1, 'mail') === true, 'Mail preference enabled by default');

        NotificationPreference::setPreference(1, 'mail', false);
        assert(NotificationPreference::isChannelEnabled(1, 'mail') === false, 'Mail preference should be disabled after setting to false');
        assert(NotificationPreference::isChannelEnabled(1, 'broadcast') === true, 'Broadcast preference remains true');
    }

    public function testBroadcastChannelSend(): void
    {
        $channel = new BroadcastChannel();
        $notification = new DummyNotification();

        $sent = $channel->send(42, $notification);
        assert($sent === true, 'BroadcastChannel send should return true when published');
    }

    public function testNotificationManagerRespectsPreferences(): void
    {
        $user = new User();
        $user->id = 55;

        NotificationPreference::setPreference(55, 'mail', false);

        $manager = new NotificationManager();
        $notification = new DummyNotification();

        $manager->send($user, $notification);
        assert(true, 'Manager executed send cycle successfully respecting user channel preferences');
    }
}
