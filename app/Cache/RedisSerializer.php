<?php

declare(strict_types=1);

namespace App\Cache;

class RedisSerializer
{
    private bool $useIgbinary;

    public function __construct()
    {
        $this->useIgbinary = function_exists('igbinary_serialize') && function_exists('igbinary_unserialize');
    }

    public function serialize(mixed $value): string
    {
        if ($this->useIgbinary) {
            $serialized = igbinary_serialize($value);
            if (is_string($serialized)) {
                return $serialized;
            }
        }
        return serialize($value);
    }

    public function unserialize(string $value): mixed
    {
        if ($this->useIgbinary) {
            $val = @igbinary_unserialize($value);
            return $val !== false ? $val : @unserialize($value, ['allowed_classes' => CacheClassWhitelist::classes()]);
        }
        return @unserialize($value, ['allowed_classes' => CacheClassWhitelist::classes()]);
    }
}
