<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin;

final class LiveTopicRegistry
{
    public function __construct(private readonly string $baseUrl = '')
    {
    }

    public function thread(int $threadId, string $event): string
    {
        $safeEvent = preg_replace('/[^a-z0-9_-]/', '', strtolower($event)) ?: 'events';
        return rtrim($this->baseUrl, '/') . '/realtime/threads/' . $threadId . '/' . $safeEvent;
    }

    public function user(int $userId): string
    {
        return rtrim($this->baseUrl, '/') . '/realtime/users/' . $userId . '/notifications';
    }
}
