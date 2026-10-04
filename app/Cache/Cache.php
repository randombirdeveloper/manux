<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;

class Cache implements CacheInterface, TtlAwareAdapterInterface
{
    private string $storageDir;
    private array $activeTags = [];

    public function __construct(?string $storageDir = null)
    {
        $configuredStorageDir = (string)($_ENV['CACHE_PATH'] ?? getenv('CACHE_PATH') ?: '');
        $this->storageDir = $storageDir ?? ($configuredStorageDir !== '' ? $configuredStorageDir : \App\Core\Path::storage('cache'));
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    public function tags(array $tags): self
    {
        $clone = clone $this;
        $clone->activeTags = $tags;
        return $clone;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $filePath = $this->getFilePath($key);
        if (!file_exists($filePath)) {
            return $default;
        }

        $content = @file_get_contents($filePath);
        if ($content === false) {
            return $default;
        }

        $data = @unserialize($content, ['allowed_classes' => CacheClassWhitelist::classes()]);
        if (!is_array($data) || !isset($data['expires_at'])) {
            return $default;
        }

        if ($data['expires_at'] !== 0 && time() > $data['expires_at']) {
            $this->delete($key);
            return $default;
        }

        return $data['value'];
    }

    public function getRemainingTtl(string $key): ?int
    {
        $filePath = $this->getFilePath($key);
        if (!file_exists($filePath)) {
            return null;
        }

        $content = @file_get_contents($filePath);
        if ($content === false) {
            return null;
        }

        $data = @unserialize($content, ['allowed_classes' => CacheClassWhitelist::classes()]);
        if (!is_array($data) || !isset($data['expires_at'])) {
            return null;
        }

        if ($data['expires_at'] === 0) {
            return 0;
        }

        $diff = (int)$data['expires_at'] - time();
        return max(0, $diff);
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        if ($ttl !== null) {
            $seconds = 0;
            if ($ttl instanceof \DateInterval) {
                $now = new \DateTimeImmutable();
                $seconds = $now->add($ttl)->getTimestamp() - time();
            } elseif (is_int($ttl)) {
                $seconds = $ttl;
            }

            if ($seconds <= 0) {
                return $this->delete($key);
            }
            $expiresAt = time() + $seconds;
        } else {
            $expiresAt = 0;
        }

        $data = [
            'value' => $value,
            'expires_at' => $expiresAt,
            'tags' => $this->activeTags,
        ];

        $filePath = $this->getFilePath($key);
        $result = @file_put_contents($filePath, serialize($data), LOCK_EX);

        if (!empty($this->activeTags)) {
            $this->associateTags($key, $this->activeTags);
        }

        return $result !== false;
    }

    public function delete(string $key): bool
    {
        $filePath = $this->getFilePath($key);
        if (is_file($filePath)) {
            try {
                return unlink($filePath);
            } catch (\Throwable $e) {
                error_log((string)__('errors.internal_error') . ': ' . $filePath . ' - ' . $e->getMessage());
                return false;
            }
        }
        return true;
    }

    public function clear(): bool
    {
        $files = glob($this->storageDir . '/*.cache');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    try {
                        unlink($file);
                    } catch (\Throwable $e) {
                        error_log((string)__('errors.internal_error') . ': ' . $file . ' - ' . $e->getMessage());
                    }
                }
            }
        }
        return true;
    }

    public function flushTags(array $tags): bool
    {
        foreach ($tags as $tag) {
            $tagFile = $this->storageDir . '/tag_' . md5($tag) . '.tag';
            if (file_exists($tagFile)) {
                $keys = file($tagFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                if (is_array($keys)) {
                    foreach ($keys as $key) {
                        $this->delete($key);
                    }
                }
                @unlink($tagFile);
            }
        }
        return true;
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $value = $this->get($key);
        if ($value !== null) {
            return $value;
        }

        $lockFile = $this->storageDir . '/lock_' . md5($key) . '.lock';
        $fp = fopen($lockFile, 'w+');
        if ($fp !== false && flock($fp, LOCK_EX)) {
            try {
                $value = $this->get($key);
                if ($value !== null) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                    @unlink($lockFile);
                    return $value;
                }

                $value = $callback();
                $this->set($key, $value, $ttl);
            } finally {
                flock($fp, LOCK_UN);
                fclose($fp);
                @unlink($lockFile);
            }
        }

        return $value;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $default);
        }
        return $result;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            $this->set((string)$key, $value, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            $this->delete((string)$key);
        }
        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    private function getFilePath(string $key): string
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
        return $this->storageDir . '/' . md5($key) . '.cache';
    }

    private function associateTags(string $key, array $tags): void
    {
        foreach ($tags as $tag) {
            $tagFile = $this->storageDir . '/tag_' . md5($tag) . '.tag';
            @file_put_contents($tagFile, $key . PHP_EOL, FILE_APPEND | LOCK_EX);
        }
    }
}
