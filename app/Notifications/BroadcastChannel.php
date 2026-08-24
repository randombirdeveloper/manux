<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Realtime\BroadcastManager;

class BroadcastChannel
{
    private BroadcastManager $broadcastManager;

    public function __construct(?BroadcastManager $broadcastManager = null)
    {
        $this->broadcastManager = $broadcastManager ?? new BroadcastManager();
    }

    public function send(int|string $notifiableId, Notification $notification): bool
    {
        $topic = "user.{$notifiableId}.notifications";
        $data = [
            'title' => $notification->getTitle(),
            'message' => $notification->getMessage(),
            'data' => $notification->getData(),
            'created_at' => date('c'),
        ];

        return $this->broadcastManager->publish($topic, $data);
    }
}

