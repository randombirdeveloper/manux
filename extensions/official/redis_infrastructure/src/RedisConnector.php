<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use Redis;

final class RedisConnector
{
    public function connect(array $config, string $host, int $port): mixed
    {
        if (!empty($config['cluster']) && class_exists(\RedisCluster::class)) {
            try {
                $seeds = $config['cluster_seeds'] ?? ["{$host}:{$port}"];
                return new \RedisCluster(null, $seeds, 1.5, 1.5);
            } catch (\Throwable) {
                return null;
            }
        }

        if (class_exists(Redis::class)) {
            try {
                $redis = new Redis();
                $timeout = (float)($config['timeout'] ?? 1.5);
                @$redis->connect($host, $port, $timeout);
                if (isset($config['password']) && is_string($config['password']) && $config['password'] !== '') {
                    @$redis->auth($config['password']);
                }
                if (isset($config['database']) && is_numeric($config['database'])) {
                    @$redis->select((int)$config['database']);
                }
                return $redis->isConnected() ? $redis : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    public function ping(mixed $redis): bool
    {
        if (!$redis) {
            return false;
        }

        try {
            if (method_exists($redis, 'isConnected') && $redis->isConnected()) {
                $res = $redis->ping();
                return $res === true || $res === '+PONG' || $res === 'PONG';
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
