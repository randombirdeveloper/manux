<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Database\EntityManager;
use App\Realtime\BroadcastManager;

class NotificationManager
{
    private EntityManager $em;
    private BroadcastManager $broadcaster;

    public function __construct(?EntityManager $em = null, ?BroadcastManager $broadcaster = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->broadcaster = $broadcaster ?? new BroadcastManager();
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $channels = $notification->via($notifiable);
        $userId = property_exists($notifiable, 'id') ? $notifiable->id : 0;

        if (in_array('database', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'database')) {
            $dbChannel = new DatabaseChannel();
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

}

