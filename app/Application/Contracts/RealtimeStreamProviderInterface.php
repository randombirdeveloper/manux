<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface RealtimeStreamProviderInterface
{
    public function broadcastEvent(string $channel, string $event, array $data): bool;

    public function recordTyping(string $channel, int $userId, string $username): bool;

    public function getActiveTypers(string $channel): array;

    public function getChannelHistory(string $channel, int $limit = 20): array;
}
