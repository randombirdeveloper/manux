<?php

declare(strict_types=1);

namespace App\Cache;

use DateInterval;
use DateTimeImmutable;
use Psr\SimpleCache\CacheInterface;

final class ArrayCache implements CacheInterface
{
    private array $storage = [];
    private array $expiresAt = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->has($key)) {
            return $default;
        }

        return $this->storage[$key];
    }

    public function set(string $key, mixed $value, null|int|DateInterval $ttl = null): bool
    {
        $this->storage[$key] = $value;

        if ($ttl instanceof DateInterval) {
            $now = new DateTimeImmutable();
            $this->expiresAt[$key] = $now->add($ttl)->getTimestamp();
        } elseif (is_int($ttl) && $ttl > 0) {
            $this->expiresAt[$key] = time() + $ttl;
        } else {
            unset($this->expiresAt[$key]);
        }

        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->storage[$key], $this->expiresAt[$key]);
        return true;
    }

    public function clear(): bool
    {
        $this->storage = [];
        $this->expiresAt = [];
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get((string)$key, $default);
        }
        return $result;
    }

    public function setMultiple(iterable $values, null|int|DateInterval $ttl = null): bool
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
        if (!array_key_exists($key, $this->storage)) {
            return false;
        }

        if (isset($this->expiresAt[$key]) && time() > $this->expiresAt[$key]) {
            $this->delete($key);
            return false;
        }

        return true;
    }
}
