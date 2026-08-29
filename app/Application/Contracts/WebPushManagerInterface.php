<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface WebPushManagerInterface
{
    public function isEnabled(): bool;

    public function getPublicKey(): string;

    public function subscribe(int $userId, array $subscriptionData): bool;

    public function unsubscribe(int $userId, string $endpoint): bool;

    public function sendPushNotification(int $userId, string $title, string $body, string $targetUrl = '/'): bool;

    public function getManifest(): array;

    public function getServiceWorkerScript(): string;
}
