<?php

declare(strict_types=1);

namespace App\Cache;

final class HybridMemoryL1Store
{
    private array $memoryL1 = [];
    private array $l1KeyTags = [];

    public function __construct(
        private readonly int $maxL1Items = 500,
        private readonly int $staleGraceSeconds = 60
    ) {
    }

    public function getMaxL1Items(): int
    {
        return $this->maxL1Items;
    }

    public function &getMemoryL1(): array
    {
        return $this->memoryL1;
    }

    public function &getL1KeyTags(): array
    {
        return $this->l1KeyTags;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->memoryL1);
    }

    public function get(string $key): ?array
    {
        return $this->memoryL1[$key] ?? null;
    }

    public function touch(string $key): void
    {
        if (isset($this->memoryL1[$key])) {
            $item = $this->memoryL1[$key];
            unset($this->memoryL1[$key]);
            $this->memoryL1[$key] = $item;
        }
    }

    public function isFresh(array $item, int $now): bool
    {
        return $item['expires_at'] === 0 || $now <= $item['expires_at'];
    }

    public function isStaleEligible(string $key, array $item, int $now): bool
    {
        if ($this->staleGraceSeconds <= 0 || !$this->isStaleAllowedForKey($key)) {
            return false;
        }

        return $now <= $item['stale_until'];
    }

    public function isStaleAllowedForKey(string $key): bool
    {
        $sensitivePrefixes = ['auth', 'user', 'session', 'perm', 'privacy', 'token', 'role'];
        $lower = strtolower($key);
        foreach ($sensitivePrefixes as $prefix) {
            if (str_starts_with($lower, $prefix) || str_contains($lower, "_{$prefix}_") || str_contains($lower, ":{$prefix}:") || str_contains($lower, ".{$prefix}.")) {
                return false;
            }
        }
        return true;
    }

    public function store(string $key, mixed $value, int $ttlSeconds = 0, array $tags = []): void
    {
        if (count($this->memoryL1) >= $this->maxL1Items) {
            $oldestKey = array_key_first($this->memoryL1);
            if ($oldestKey !== null) {
                unset($this->memoryL1[$oldestKey], $this->l1KeyTags[$oldestKey]);
            }
        }

        $now = time();
        $this->memoryL1[$key] = [
            'value' => $value,
            'expires_at' => $ttlSeconds > 0 ? $now + $ttlSeconds : 0,
            'stale_until' => $ttlSeconds > 0 ? $now + $ttlSeconds + $this->staleGraceSeconds : 0,
        ];

        if (!empty($tags)) {
            $this->l1KeyTags[$key] = $tags;
        }
    }

    public function delete(string $key): void
    {
        unset($this->memoryL1[$key], $this->l1KeyTags[$key]);
    }

    public function clear(): void
    {
        $this->memoryL1 = [];
        $this->l1KeyTags = [];
    }

    public function count(): int
    {
        return count($this->memoryL1);
    }

    public function byteSize(): int
    {
        return strlen(serialize($this->memoryL1));
    }
}
