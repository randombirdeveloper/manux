<?php

declare(strict_types=1);

namespace App\Queue\drivers;

final class RedisQueueLuaScripts
{
    public const string POP = <<<'LUA'
local queueKey = KEYS[1]
local delayedKey = KEYS[2]
local reservedKey = KEYS[3]
local now = tonumber(ARGV[1])
local leaseSeconds = tonumber(ARGV[2])

local expiredDelayed = redis.call('zrangebyscore', delayedKey, '-inf', now)
for _, payload in ipairs(expiredDelayed) do
    redis.call('zrem', delayedKey, payload)
    redis.call('rpush', queueKey, payload)
end

local expiredReserved = redis.call('zrangebyscore', reservedKey, '-inf', now)
for _, payload in ipairs(expiredReserved) do
    redis.call('zrem', reservedKey, payload)
    redis.call('rpush', queueKey, payload)
end

local payload = redis.call('lpop', queueKey)
if payload then
    local expiry = now + leaseSeconds
    redis.call('zadd', reservedKey, expiry, payload)
    return payload
end

return nil
LUA;

    public const string ACK = <<<'LUA'
local reservedKey = KEYS[1]
local payload = ARGV[1]
return redis.call('zrem', reservedKey, payload)
LUA;

    public const string NACK = <<<'LUA'
local queueKey = KEYS[1]
local delayedKey = KEYS[2]
local reservedKey = KEYS[3]
local payload = ARGV[1]
local delaySeconds = tonumber(ARGV[2])
local now = tonumber(ARGV[3])

redis.call('zrem', reservedKey, payload)

if delaySeconds > 0 then
    local availableAt = now + delaySeconds
    redis.call('zadd', delayedKey, availableAt, payload)
else
    redis.call('rpush', queueKey, payload)
end

return 1
LUA;

    public const string DEAD_LETTER = <<<'LUA'
local reservedKey = KEYS[1]
local deadLetterKey = KEYS[2]
local payload = ARGV[1]

redis.call('zrem', reservedKey, payload)
redis.call('rpush', deadLetterKey, payload)
return 1
LUA;
}
