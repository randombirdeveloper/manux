<?php

declare(strict_types=1);

namespace App\Services;

use Psr\SimpleCache\CacheInterface;

final class ThreadPresenceService
{
    private const int TTL_SECONDS = 60;
    private const string CACHE_PREFIX = 'thread_presence_';

    public function __construct(
        private readonly ?CacheInterface $cache = null
    ) {
    }

    public function ping(int $threadId, int|string $userId, ?string $username = null, ?string $avatarUrl = null): array
    {
        $key = self::CACHE_PREFIX . $threadId;
        $now = time();
        $viewers = $this->getViewersData($key);

        $viewerKey = (string)$userId;
        $viewers[$viewerKey] = [
            'id' => $userId,
            'username' => $username ?? "User {$userId}",
            'avatar_url' => $avatarUrl,
            'last_seen' => $now,
        ];

        $viewers = $this->pruneStaleViewers($viewers, $now);
        $this->saveViewersData($key, $viewers);

        return $this->formatViewersList($viewers);
    }

    public function getViewers(int $threadId): array
    {
        $key = self::CACHE_PREFIX . $threadId;
        $now = time();
        $viewers = $this->getViewersData($key);
        $activeViewers = $this->pruneStaleViewers($viewers, $now);

        if (count($activeViewers) !== count($viewers)) {
            $this->saveViewersData($key, $activeViewers);
        }

        return $this->formatViewersList($activeViewers);
    }

    public function leave(int $threadId, int|string $userId): void
    {
        $key = self::CACHE_PREFIX . $threadId;
        $viewers = $this->getViewersData($key);
        $viewerKey = (string)$userId;

        if (isset($viewers[$viewerKey])) {
            unset($viewers[$viewerKey]);
            $this->saveViewersData($key, $viewers);
        }
    }

    private function getViewersData(string $key): array
    {
        if ($this->cache !== null) {
            $data = $this->cache->get($key);
            if (is_array($data)) {
                return $data;
            }
        }
        return [];
    }

    private function saveViewersData(string $key, array $viewers): void
    {
        if ($this->cache !== null) {
            $this->cache->set($key, $viewers, self::TTL_SECONDS * 2);
        }
    }

    private function pruneStaleViewers(array $viewers, int $now): array
    {
        $active = [];
        $cutoff = $now - self::TTL_SECONDS;

        foreach ($viewers as $id => $viewer) {
            if (($viewer['last_seen'] ?? 0) >= $cutoff) {
                $active[$id] = $viewer;
            }
        }

        return $active;
    }

    private function formatViewersList(array $viewers): array
    {
        return [
            'count' => count($viewers),
            'viewers' => array_values($viewers),
        ];
    }
}
