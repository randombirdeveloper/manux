<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Application\Contracts\EntityStoreInterface;
use App\Realtime\BroadcastManager;

class NotificationManager
{
    private EntityStoreInterface $em;
    private BroadcastManager $broadcaster;

    public function __construct(?EntityStoreInterface $em = null, ?BroadcastManager $broadcaster = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->broadcaster = $broadcaster ?? new BroadcastManager();
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $channels = $notification->via($notifiable);
        $userId = property_exists($notifiable, 'id') ? $notifiable->id : 0;

        if (in_array('database', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'database')) {
            $dbChannel = new DatabaseChannel($this->em);
            $dbChannel->send($userId, $notification);
        }

        if (in_array('broadcast', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'broadcast')) {
            $broadcastChannel = new BroadcastChannel($this->broadcaster);
            $broadcastChannel->send($userId, $notification);
        }

        if (in_array('mail', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'mail')) {
            $mailChannel = new MailChannel();
            $mailChannel->send($userId, $notification);
        }
    }

    public function notifyUser(int $userId, string $type, array $data = []): bool
    {
        $dbChannel = new DatabaseChannel($this->em);
        $dbChannel->send($userId, $type, $data);
        return true;
    }
}
