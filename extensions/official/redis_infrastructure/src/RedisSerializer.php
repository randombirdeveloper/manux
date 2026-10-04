<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Cache\CacheClassWhitelist;

final class RedisSerializer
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
        $allowed = class_exists(CacheClassWhitelist::class) ? CacheClassWhitelist::classes() : true;
        if ($this->useIgbinary) {
            $val = @igbinary_unserialize($value);
            return $val !== false ? $val : @unserialize($value, ['allowed_classes' => $allowed]);
        }
        return @unserialize($value, ['allowed_classes' => $allowed]);
    }
}
