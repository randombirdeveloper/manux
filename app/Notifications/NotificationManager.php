<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Application\Contracts\EntityStoreInterface;
use App\Realtime\BroadcastManager;

class NotificationManager
{
    private ?EntityStoreInterface $em;
    private BroadcastManager $broadcaster;
    private MailChannel $mailChannel;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?BroadcastManager $broadcaster = null,
        ?MailChannel $mailChannel = null
    )
    {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->broadcaster = $broadcaster ?? new BroadcastManager();
        $this->mailChannel = $mailChannel ?? new MailChannel();
    }

    public function send(object $notifiable, Notification $notification): void
    {
        $channels = $notification->via($notifiable);
        $userId = property_exists($notifiable, 'id') ? $notifiable->id : 0;

        if ($this->em !== null && in_array('database', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'database')) {
            $dbChannel = new DatabaseChannel($this->em);
            $dbChannel->send($userId, $notification);
        }

        if (in_array('broadcast', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'broadcast')) {
            $broadcastChannel = new BroadcastChannel($this->broadcaster);
            $broadcastChannel->send($userId, $notification);
        }

        if (in_array('mail', $channels, true) && NotificationPreference::isChannelEnabled($userId, 'mail')) {
            $this->mailChannel->send($notifiable, $notification);
        }
    }

    public function notifyUser(int $userId, string $type, array $data = []): bool
    {
        $dbChannel = new DatabaseChannel($this->em);
        $dbChannel->send($userId, $type, $data);
        return true;
    }
}
