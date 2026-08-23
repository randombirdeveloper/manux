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

        if (in_array('database', $channels, true)) {
            $data = $notification->toDatabase($notifiable);
            // Save to database notification queue or audit log
        }

        if (in_array('broadcast', $channels, true)) {
            $data = $notification->toBroadcast($notifiable);
            $userId = property_exists($notifiable, 'id') ? (int)$notifiable->id : 0;
            $this->broadcaster->publish("user-{$userId}-notifications", $data);
        }

        if (in_array('mail', $channels, true)) {
            $mailData = $notification->toMail($notifiable);
            // Dispatch Mail job
        }
    }
}
