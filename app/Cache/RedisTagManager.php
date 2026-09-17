<?php

declare(strict_types=1);

namespace App\Cache;

class RedisTagManager
{
    public function attachTags(mixed $redis, string $prefixedKey, array $tags): void
    {
        if (!$redis || empty($tags)) {
            return;
        }

        foreach ($tags as $tag) {
            $redis->sAdd("tag:{$tag}", $prefixedKey);
        }
    }

    public function attachTagsPipeline(mixed $pipeline, string $prefixedKey, array $tags): void
    {
        if (!$pipeline || empty($tags)) {
            return;
        }

        foreach ($tags as $tag) {
            $pipeline->sAdd("tag:{$tag}", $prefixedKey);
        }
    }

    public function flushTags(mixed $redis, array $tags): bool
    {
        if (!$redis || !$redis->isConnected() || empty($tags)) {
            return false;
        }

        $lua = '
            for _, tag in ipairs(KEYS) do
                local tagKey = "tag:" .. tag
                local members = redis.call("SMEMBERS", tagKey)
                if #members > 0 then
                    redis.call("DEL", unpack(members))
                end
                redis.call("DEL", tagKey)
            end
            return 1
        ';

        try {
            $redis->eval($lua, $tags, count($tags));
            return true;
        } catch (\Throwable) {
            foreach ($tags as $tag) {
                $keys = $redis->sMembers("tag:{$tag}");
                if (is_array($keys) && !empty($keys)) {
                    $redis->del(...$keys);
                }
                $redis->del("tag:{$tag}");
            }
            return true;
        }
    }
}
