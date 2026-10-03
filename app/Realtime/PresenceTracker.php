<?php

declare(strict_types=1);

namespace App\Realtime;

use Throwable;

class PresenceTracker
{
    private static array $presenceMap = [];
    private static ?object $redis = null;

    public static function setRedis(?object $redis): void
    {
        self::$redis = $redis;
    }

    public static function getRedis(): ?object
    {
        return self::$redis;
    }

    public static function join(string $channel, int|string $userId, array $userInfo = [], int $ttlSeconds = 60, ?string $tenantId = null): void
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;

        $data = array_merge([
            'user_id' => $userId,
            'joined_at' => date('c'),
            'last_seen' => time(),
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
                        self::$redis->expire($redisKey, max(120, $ttlSeconds * 2));
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public static function heartbeat(string $channel, int|string $userId, int $ttlSeconds = 60, ?string $tenantId = null): void
    {
        $tenantPrefix = $tenantId !== null ? "{$tenantId}:" : '';
        $scopedChannel = $tenantPrefix . $channel;

        if (isset(self::$presenceMap[$scopedChannel][$userId])) {
            self::$presenceMap[$scopedChannel][$userId]['last_seen'] = time();
        }

        if (self::$redis !== null) {
            try {
                $redisKey = "presence:channel:{$scopedChannel}";
                if (method_exists(self::$redis, 'expire')) {
                    self::$redis->expire($redisKey, max(120, $ttlSeconds * 2));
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
    }
}
