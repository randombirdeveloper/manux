<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\IdempotencyStoreInterface;
use App\Cache\Cache;
use Psr\SimpleCache\CacheInterface;

final class DefaultIdempotencyStore implements IdempotencyStoreInterface
{
    private CacheInterface $cache;

    public function __construct(?CacheInterface $cache = null)
    {
        $this->cache = $cache ?? (class_exists(Cache::class) ? new Cache() : new \App\Cache\ArrayCache());
    }

    public function get(string $scopedKey): ?array
    {
        $raw = $this->cache->get($scopedKey);
        if ($raw === null) {
            return null;
        }

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }

    public function reserve(string $scopedKey, string $fingerprint, int $ttl): bool
    {
        $existing = $this->get($scopedKey);
        if ($existing !== null) {
            return false;
        }

        $record = [
            'status' => 'processing',
            'fingerprint' => $fingerprint,
            'reserved_at' => time(),
            'response' => null,
        ];

        return (bool)$this->cache->set($scopedKey, json_encode($record), $ttl);
    }

    public function complete(string $scopedKey, array $responseData, int $ttl): void
    {
        $existing = $this->get($scopedKey);
        $fingerprint = (string)($existing['fingerprint'] ?? '');

        $record = [
            'status' => 'completed',
            'fingerprint' => $fingerprint,
            'completed_at' => time(),
            'response' => $responseData,
        ];

        $this->cache->set($scopedKey, json_encode($record), $ttl);
    }

    public function fail(string $scopedKey): void
    {
        $this->cache->delete($scopedKey);
    }
}
