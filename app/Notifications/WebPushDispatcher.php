<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Cache\Cache;

class WebPushDispatcher implements WebPushDispatcherInterface
{
    private Cache $cache;

    public function __construct(?Cache $cache = null)
    {
        $this->cache = $cache ?? new Cache();
    }

    public function subscribe(int $userId, string $endpoint, string $p256dhKey, string $authKey): array
    {
        $subscription = [
            'user_id' => $userId,
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => $p256dhKey,
                'auth' => $authKey,
            ],
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $key = 'push_sub_' . $userId . '_' . md5($endpoint);
        $this->cache->set($key, $subscription, 86400 * 30);

        return $subscription;
    }

    public function unsubscribe(int $userId, string $endpoint): bool
    {
        $key = 'push_sub_' . $userId . '_' . md5($endpoint);
        return $this->cache->delete($key);
    }

    public function sendNotification(int $userId, string $title, string $body, ?string $icon = null, ?string $url = null): bool
    {
        $payload = [
            'user_id' => $userId,
            'title' => $title,
            'body' => $body,
            'icon' => $icon ?? '/assets/images/logo.png',
            'url' => $url ?? '/',
            'timestamp' => time(),
        ];

        $queueKey = 'push_queue_' . $userId;
        $queue = $this->cache->get($queueKey, []);
        if (!is_array($queue)) {
            $queue = [];
        }

        $queue[] = $payload;
        return $this->cache->set($queueKey, $queue, 86400);
    }
}
