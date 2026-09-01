<?php

declare(strict_types=1);

namespace App\Notifications;

interface WebPushDispatcherInterface
{
    public function subscribe(int $userId, string $endpoint, string $p256dhKey, string $authKey): array;
    public function unsubscribe(int $userId, string $endpoint): bool;
    public function sendNotification(int $userId, string $title, string $body, ?string $icon = null, ?string $url = null): bool;
}
