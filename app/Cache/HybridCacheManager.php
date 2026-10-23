<?php

declare(strict_types=1);

namespace App\Cache;

use DateInterval;
use DateTimeImmutable;
use Psr\SimpleCache\CacheInterface;

final class HybridCacheManager implements CacheInterface
{
    public const string NULL_SENTINEL = '__HYBRID_CACHE_NULL__';
    public const string TAG_WRAPPER_SENTINEL = '__HYBRID_TAG_WRAPPER__';
    public const string TAG_VERSION_PREFIX = '_hybrid_tv:';

    private array $tagVersions = [];
    private CacheInterface $persistentL2;
    private array $activeTags = [];
    private bool $supportsTags;
    private bool $supportsFlushTags;
    private HybridCacheStatsTracker $statsTracker;
    private HybridTagVersionManager $tagManager;
    private HybridMemoryL1Store $l1;
    private HybridCacheWarmer $warmer;
    private HybridCacheBatchOps $batchOps;

    public function __construct(
        ?CacheInterface $persistentL2 = null,
        int $maxL1Items = 500,
        int $staleGraceSeconds = 60,
        ?HybridCacheStatsTracker $statsTracker = null,
        ?HybridTagVersionManager $tagManager = null,
        ?HybridMemoryL1Store $l1 = null,
        ?HybridCacheWarmer $warmer = null,
        ?HybridCacheBatchOps $batchOps = null
    ) {
        while ($persistentL2 instanceof self) {
            $persistentL2 = $persistentL2->persistentL2;
        }
        $this->persistentL2 = $persistentL2 ?? new Cache();
        $this->supportsTags = method_exists($this->persistentL2, 'tags');
        $this->supportsFlushTags = method_exists($this->persistentL2, 'flushTags');
        $this->statsTracker = $statsTracker ?? new HybridCacheStatsTracker();
        $this->tagManager = $tagManager ?? new HybridTagVersionManager();
        $this->l1 = $l1 ?? new HybridMemoryL1Store(max(10, $maxL1Items), max(0, $staleGraceSeconds));
        $this->warmer = $warmer ?? new HybridCacheWarmer();
        $this->batchOps = $batchOps ?? new HybridCacheBatchOps();
    }

    public function tags(array $tags): self
    {
        $clone = clone $this;
        $clone->activeTags = $tags;
        $clone->l1 = $this->l1;
        $clone->tagVersions = &$this->tagVersions;
        return $clone;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->l1->get($key);
        if ($item !== null) {
            $now = time();
            if ($this->l1->isFresh($item, $now)) {
                $unpacked = $this->unpackCachedValue($key, $item['value']);
                if ($unpacked === null && $item['value'] !== self::NULL_SENTINEL && (!is_array($item['value']) || ($item['value']['__type'] ?? null) === self::TAG_WRAPPER_SENTINEL)) {
                    $this->l1->delete($key);
                    $this->statsTracker->recordMiss();
                    return $default;
                }
                $this->statsTracker->recordHit();
                $this->statsTracker->recordL1Hit();
                $this->l1->touch($key);
                return $unpacked;
            }

            if ($this->l1->isStaleEligible($key, $item, $now)) {
                $staleResult = $this->resolveStaleHit($key, $item);
                if ($staleResult !== null || $item['value'] === self::NULL_SENTINEL) {
                    return $staleResult;
                }
            }

            $this->l1->delete($key);
        }

        try {
            $val = $this->persistentL2->get($key, null);
        } catch (\Throwable) {
            $val = null;
        }

        if ($val !== null) {
            $unpacked = $this->unpackCachedValue($key, $val);
            if ($unpacked === null && $val !== self::NULL_SENTINEL && (!is_array($val) || ($val['__type'] ?? null) === self::TAG_WRAPPER_SENTINEL)) {
                $this->statsTracker->recordMiss();
                return $default;
            }
            $this->statsTracker->recordHit();
            $this->statsTracker->recordL2Hit();
            $remainingTtl = $this->persistentL2 instanceof TtlAwareAdapterInterface ? ($this->persistentL2->getRemainingTtl($key) ?? 0) : 0;
            $this->l1->store($key, $val, $remainingTtl);
            return $unpacked;
        }

        $this->statsTracker->recordMiss();
        return $default;
    }

    private function resolveStaleHit(string $key, array $item): mixed
    {
        try {
            $refreshed = $this->persistentL2->get($key, null);
            if ($refreshed !== null) {
                $unpacked = $this->unpackCachedValue($key, $refreshed);
                if ($unpacked !== null || $refreshed === self::NULL_SENTINEL) {
                    $this->statsTracker->recordStaleCombinedHit();
                    $rem = $this->persistentL2 instanceof TtlAwareAdapterInterface ? ($this->persistentL2->getRemainingTtl($key) ?? 0) : 0;
                    $this->l1->store($key, $refreshed, $rem);
                    return $unpacked;
                }
            }
        } catch (\Throwable) {
            $unpacked = $this->unpackCachedValue($key, $item['value']);
            if ($unpacked !== null || $item['value'] === self::NULL_SENTINEL) {
                $this->statsTracker->recordStaleCombinedHit();
                return $unpacked;
            }
        }
        return null;
    }

    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        $seconds = $this->resolveTtlSeconds($ttl);
        if ($ttl !== null && $seconds <= 0) {
            return $this->delete($key);
        }

        $wrapped = $this->tagManager->wrapValue($value, $this->activeTags, $this->persistentL2, $this->tagVersions);
        $this->l1->store($key, $wrapped, $seconds, $this->activeTags);

        try {
            if (!empty($this->activeTags) && $this->supportsTags && method_exists($this->persistentL2, 'tags')) {
                return $this->persistentL2->tags($this->activeTags)->set($key, $wrapped, $ttl);
            }
            return $this->persistentL2->set($key, $wrapped, $ttl);
        } catch (\Throwable) {
            return false;
        }
    }

    public function delete(string $key): bool
    {
        $this->l1->delete($key);
        return $this->persistentL2->delete($key);
    }

    public function clear(): bool
    {
        $this->l1->clear();
        $this->tagVersions = [];
        return $this->persistentL2->clear();
    }

    public function flushTags(array $tags): bool
    {
        return $this->tagManager->flushTags($tags, $this->persistentL2, $this->l1->getMemoryL1(), $this->l1->getL1KeyTags(), $this->tagVersions, $this->supportsFlushTags);
    }

    public function invalidateTags(array $tags): bool
    {
        return $this->flushTags($tags);
    }

    public function getTagVersion(string $tag): int
    {
        return $this->tagManager->getTagVersion($tag, $this->persistentL2, $this->tagVersions);
    }

    public function getTagVersions(array $tags): array
    {
        return $this->tagManager->getTagVersions($tags, $this->persistentL2, $this->tagVersions);
    }

    public function areTagVersionsValid(array $tagVersions): bool
    {
        return $this->tagManager->areTagVersionsValid($tagVersions, $this->persistentL2, $this->tagVersions);
    }

    public function remember(string $key, int $ttl, callable $callback, bool $cacheNull = true, int $nullTtl = 30): mixed
    {
        return $this->batchOps->remember(
            $key,
            $ttl,
            $callback,
            fn (string $k): bool => $this->has($k),
            fn (string $k): mixed => $this->get($k),
            fn (string $k, mixed $v, ?int $t): bool => $this->set($k, $v, $t),
            $cacheNull,
            $nullTtl
        );
    }

    public function warmup(array $keys, ?callable $loader = null): int
    {
        return $this->warmer->warmup($keys, $loader, $this->persistentL2, $this->l1, fn (string $k, mixed $v): bool => $this->set($k, $v));
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        return $this->batchOps->getMultiple($keys, fn (string $k, mixed $d): mixed => $this->get($k, $d), $default);
    }

    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        return $this->batchOps->setMultiple($values, fn (string $k, mixed $v, DateInterval|int|null $t): bool => $this->set($k, $v, $t), $ttl);
    }

    public function deleteMultiple(iterable $keys): bool
    {
        return $this->batchOps->deleteMultiple($keys, fn (string $k): bool => $this->delete($k));
    }

    public function has(string $key): bool
    {
        $item = $this->l1->get($key);
        if ($item !== null) {
            if ($this->l1->isFresh($item, time())) {
                if (is_array($item['value']) && ($item['value']['__type'] ?? null) === self::TAG_WRAPPER_SENTINEL) {
                    if (!$this->tagManager->areTagVersionsValid((array)($item['value']['tag_versions'] ?? []), $this->persistentL2, $this->tagVersions)) {
                        $this->l1->delete($key);
                        return false;
                    }
                }
                return true;
            }
            if ($this->l1->isStaleEligible($key, $item, time())) {
                return true;
            }
        }

        try {
            $val = $this->persistentL2->get($key, null);
            if ($val !== null) {
                if (is_array($val) && ($val['__type'] ?? null) === self::TAG_WRAPPER_SENTINEL) {
                    return $this->tagManager->areTagVersionsValid((array)($val['tag_versions'] ?? []), $this->persistentL2, $this->tagVersions);
                }
                return true;
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }

    public function getStats(): array
    {
        return $this->statsTracker->getStats($this->l1->count(), $this->l1->getMaxL1Items(), $this->l1->byteSize());
    }

    public function resetStats(): void
    {
        $this->statsTracker->reset();
    }

    private function unpackCachedValue(string $key, mixed $raw): mixed
    {
        return $this->tagManager->unpackCachedValue($key, $raw, $this->persistentL2, $this->tagVersions, fn (string $k): bool => $this->delete($k));
    }

    private function resolveTtlSeconds(DateInterval|int|null $ttl): int
    {
        if ($ttl instanceof DateInterval) {
            return (new DateTimeImmutable())->add($ttl)->getTimestamp() - time();
        }
        return is_int($ttl) ? $ttl : 0;
    }
}
