<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\Job;
use App\Queue\QueueInterface;
use Redis;

class RedisQueueDriver implements QueueInterface
{
    private mixed $redis;
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $host = $config['host'] ?? '127.0.0.1';
        $port = (int)($config['port'] ?? 6379);

        if (class_exists(\Redis::class)) {
            try {
                $this->redis = new Redis();
                @$this->redis->connect($host, $port, 1.5);
            } catch (\Throwable $e) {
                $this->redis = null;
            }
        } else {
            $this->redis = null;
        }
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $serialized = serialize($job);
        $payload = json_encode([
            'job' => $serialized,
            'pushed_at' => time(),
        ]);

        if ($this->redis && $this->redis->isConnected()) {
            return (bool)$this->redis->rPush("queues:{$queue}", $payload);
        }

        $dir = __DIR__ . '/../../../storage/queue';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = "{$dir}/{$queue}_" . microtime(true) . '_' . uniqid() . '.job';
        return file_put_contents($file, $payload) !== false;
    }

    public function pop(string $queue = 'default'): ?Job
    {
        if ($this->redis && $this->redis->isConnected()) {
            $payloadStr = $this->redis->lPop("queues:{$queue}");
            if (!$payloadStr) {
                return null;
            }
            $payload = json_decode($payloadStr, true);
            if (isset($payload['job'])) {
                $job = @unserialize($payload['job'], ['allowed_classes' => true]);
                return $job instanceof Job ? $job : null;
            }
            return null;
        }

        $dir = __DIR__ . '/../../../storage/queue';
        if (!is_dir($dir)) {
            return null;
        }
        $files = glob("{$dir}/{$queue}_*.job");
        if (empty($files)) {
            return null;
        }
        sort($files);
        $file = $files[0];
        $content = file_get_contents($file);
        @unlink($file);

        if ($content) {
            $payload = json_decode($content, true);
            if (isset($payload['job'])) {
                $job = @unserialize($payload['job'], ['allowed_classes' => true]);
                return $job instanceof Job ? $job : null;
            }
        }

        return null;
    }

    public function size(string $queue = 'default'): int
    {
        if ($this->redis && $this->redis->isConnected()) {
            return (int)$this->redis->lLen("queues:{$queue}");
        }

        $dir = __DIR__ . '/../../../storage/queue';
        if (!is_dir($dir)) {
            return 0;
        }
        $files = glob("{$dir}/{$queue}_*.job");
        return is_array($files) ? count($files) : 0;
    }

    public function clear(string $queue = 'default'): bool
    {
        if ($this->redis && $this->redis->isConnected()) {
            return (bool)$this->redis->del("queues:{$queue}");
        }

        $dir = __DIR__ . '/../../../storage/queue';
        if (!is_dir($dir)) {
            return true;
        }
        $files = glob("{$dir}/{$queue}_*.job");
        if (is_array($files)) {
            foreach ($files as $f) {
                @unlink($f);
            }
        }
        return true;
    }

    public function getConfig(): array
    {
        return $this->config;
    }
}

