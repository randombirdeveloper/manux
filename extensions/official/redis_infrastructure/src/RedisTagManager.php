<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

final class RedisTagManager
{
    public function attachTags(mixed $redis, string $itemKey, array $tags): void
    {
        if (!$redis || empty($tags) || !method_exists($redis, 'pipeline')) {
            return;
        }

        $pipe = $redis->pipeline();
        foreach ($tags as $tag) {
            $tagKey = "tag:{$tag}";
            $pipe->sAdd($tagKey, $itemKey);
        }
        $pipe->{'exec'}();
    }

    public function attachTagsPipeline(mixed $pipeline, string $itemKey, array $tags): void
    {
        if (!$pipeline || empty($tags)) {
            return;
        }

        foreach ($tags as $tag) {
            $tagKey = "tag:{$tag}";
            $pipeline->sAdd($tagKey, $itemKey);
        }
    }

    public function flushTags(mixed $redis, array $tags): bool
    {
        if (!$redis || empty($tags) || !method_exists($redis, 'pipeline')) {
            return false;
        }

        $allKeys = [];
        foreach ($tags as $tag) {
            $tagKey = "tag:{$tag}";
            if (method_exists($redis, 'sMembers')) {
                $members = $redis->sMembers($tagKey);
                if (is_array($members)) {
                    foreach ($members as $m) {
                        $allKeys[] = (string)$m;
                    }
                }
            }
            $allKeys[] = $tagKey;
        }

        if (empty($allKeys)) {
            return true;
        }

        $uniqueKeys = array_values(array_unique($allKeys));
        if (method_exists($redis, 'del')) {
            $redis->del(...$uniqueKeys);
        }

        return true;
    }
}
