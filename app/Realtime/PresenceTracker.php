<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Cache\Cache;
use Psr\SimpleCache\CacheInterface;
use Throwable;

class PresenceTracker
{
    private static array $presenceMap = [];
    private static ?object $redis = null;
    private static ?CacheInterface $cache = null;

    public static function setRedis(?object $redis): void
    {
        self::$redis = $redis;
    }

    public static function getRedis(): ?object
    {
        return self::$redis;
    }

    public static function setCache(?CacheInterface $cache): void
    {
        self::$cache = $cache;
    }

    public static function getCache(): ?CacheInterface
    {
        return self::$cache;
    }

    public static function enableFileCacheFallback(?string $storageDir = null): void
    {
        self::$cache = new Cache($storageDir);
    }

    public static function join(string $channel, int|string $userId, array $userInfo = [], int $ttlSeconds = 60, ?string $tenantId = null): void
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;
        $effectiveTtl = max(120, $ttlSeconds * 2);

        $data = array_merge([
            'user_id' => $userId,
            'joined_at' => date('c'),
            'last_seen' => time(),
            'ttl' => $effectiveTtl,
        ], $userInfo);

        self::$presenceMap[$scopedChannel][$userId] = $data;

        if (self::$redis !== null) {
            try {
                $redisKey = "presence:channel:{$scopedChannel}";
                $userKey = (string)$userId;
                $payload = (string)json_encode($data, JSON_UNESCAPED_UNICODE);

                if (method_exists(self::$redis, 'hSet')) {
                    self::$redis->hSet($redisKey, $userKey, $payload);
                    if (method_exists(self::$redis, 'expire')) {
                        self::$redis->expire($redisKey, $effectiveTtl);
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            return;
        }

        $cache = self::resolveCache();
        if ($cache !== null) {
            try {
                $cacheKey = self::cacheKey($scopedChannel);
                $members = self::pruneExpiredMembers((array)$cache->get($cacheKey, []));
                $members[(string)$userId] = $data;
                $cache->set($cacheKey, $members, $effectiveTtl);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public static function heartbeat(string $channel, int|string $userId, int $ttlSeconds = 60, ?string $tenantId = null): void
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;
        $effectiveTtl = max(120, $ttlSeconds * 2);
        $now = time();

        if (isset(self::$presenceMap[$scopedChannel][$userId])) {
            self::$presenceMap[$scopedChannel][$userId]['last_seen'] = $now;
            self::$presenceMap[$scopedChannel][$userId]['ttl'] = $effectiveTtl;
        }

        if (self::$redis !== null) {
            try {
                $redisKey = "presence:channel:{$scopedChannel}";
                if (method_exists(self::$redis, 'expire')) {
                    self::$redis->expire($redisKey, $effectiveTtl);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            return;
        }

        $cache = self::resolveCache();
        if ($cache !== null) {
            try {
                $cacheKey = self::cacheKey($scopedChannel);
                $members = self::pruneExpiredMembers((array)$cache->get($cacheKey, []));
                $userKey = (string)$userId;
                if (isset($members[$userKey]) && is_array($members[$userKey])) {
                    $members[$userKey]['last_seen'] = $now;
                    $members[$userKey]['ttl'] = $effectiveTtl;
                    $cache->set($cacheKey, $members, $effectiveTtl);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public static function leave(string $channel, int|string $userId, ?string $tenantId = null): void
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;

        unset(self::$presenceMap[$scopedChannel][$userId]);
        if (empty(self::$presenceMap[$scopedChannel])) {
            unset(self::$presenceMap[$scopedChannel]);
        }

        if (self::$redis !== null) {
            try {
                $redisKey = "presence:channel:{$scopedChannel}";
                $userKey = (string)$userId;
                if (method_exists(self::$redis, 'hDel')) {
                    self::$redis->hDel($redisKey, $userKey);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            return;
        }

        $cache = self::resolveCache();
        if ($cache !== null) {
            try {
                $cacheKey = self::cacheKey($scopedChannel);
                $members = self::pruneExpiredMembers((array)$cache->get($cacheKey, []));
                unset($members[(string)$userId]);
                if (empty($members)) {
                    $cache->delete($cacheKey);
                } else {
                    $cache->set($cacheKey, $members, 120);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public static function getMembers(string $channel, ?string $tenantId = null): array
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;

        if (self::$redis !== null) {
            try {
                $redisKey = "presence:channel:{$scopedChannel}";
                if (method_exists(self::$redis, 'hGetAll')) {
                    $all = self::$redis->hGetAll($redisKey);
                    if (is_array($all) && !empty($all)) {
                        $members = [];
                        foreach ($all as $raw) {
                            $decoded = json_decode((string)$raw, true);
                            if (is_array($decoded)) {
                                $members[] = $decoded;
                            }
                        }
                        return $members;
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $cache = self::resolveCache();
        if ($cache !== null) {
            try {
                $cacheKey = self::cacheKey($scopedChannel);
                $cached = self::pruneExpiredMembers((array)$cache->get($cacheKey, []));
                $inMemory = self::$presenceMap[$scopedChannel] ?? [];
                foreach ($inMemory as $uid => $info) {
                    $cached[(string)$uid] = $info;
                }
                return array_values($cached);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return array_values(self::$presenceMap[$scopedChannel] ?? []);
    }

    public static function getMemberCount(string $channel, ?string $tenantId = null): int
    {
        return count(self::getMembers($channel, $tenantId));
    }

    public static function reset(): void
    {
        self::$presenceMap = [];
        self::$redis = null;
        self::$cache = null;
    }

    private static function resolveCache(): ?CacheInterface
    {
        return self::$cache;
    }

    private static function cacheKey(string $scopedChannel): string
    {
        return 'presence_channel_' . md5($scopedChannel);
    }

    private static function pruneExpiredMembers(array $members): array
    {
        $now = time();
        $active = [];
        foreach ($members as $key => $member) {
            if (!is_array($member)) {
                continue;
            }
            $lastSeen = (int)($member['last_seen'] ?? 0);
            $ttl = max(30, (int)($member['ttl'] ?? 120));
            if ($lastSeen > 0 && ($now - $lastSeen) <= $ttl) {
                $active[(string)$key] = $member;
            }
        }
        return $active;
    }
}
