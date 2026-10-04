<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

final class RedisQueueLuaScripts
{
    public const POP = <<<'LUA'
local queue = KEYS[1]
local delayed = KEYS[2]
local reserved = KEYS[3]
local now = tonumber(ARGV[1])
local lease = tonumber(ARGV[2])

local expired = redis.call('zrangebyscore', delayed, '-inf', now)
if #expired > 0 then
    for _, item in ipairs(expired) do
        redis.call('rpush', queue, item)
    end
    redis.call('zremrangebyscore', delayed, '-inf', now)
end

local job = redis.call('lpop', queue)
if job then
    local expiresAt = now + lease
    redis.call('zadd', reserved, expiresAt, job)
    return job
end

return nil
LUA;

    public const ACK = <<<'LUA'
local reserved = KEYS[1]
local payload = ARGV[1]
return redis.call('zrem', reserved, payload)
LUA;

    public const NACK = <<<'LUA'
local queue = KEYS[1]
local delayed = KEYS[2]
local reserved = KEYS[3]
local payload = ARGV[1]
local delaySeconds = tonumber(ARGV[2])
local now = tonumber(ARGV[3])

redis.call('zrem', reserved, payload)
if delaySeconds > 0 then
    redis.call('zadd', delayed, now + delaySeconds, payload)
else
    redis.call('rpush', queue, payload)
end
return 1
LUA;

    public const DEAD_LETTER = <<<'LUA'
local reserved = KEYS[1]
local dlq = KEYS[2]
local payload = ARGV[1]

redis.call('zrem', reserved, payload)
redis.call('rpush', dlq, payload)
return 1
LUA;
}
