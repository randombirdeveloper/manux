<?php

declare(strict_types=1);

namespace App\Core;

class Config
{
    private static array $items = [];

    public static function load(string $configDir): void
    {
        $cacheFile = \App\Core\ConfigLoader::getCachePath();
        if (file_exists($cacheFile)) {
            $cached = \App\Core\ConfigLoader::loadFile($cacheFile);
            if (is_array($cached)) {
                self::$items = $cached;
                return;
            }
        }

        self::$items = \App\Core\ConfigLoader::loadDirectory($configDir);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $array = self::$items;

        foreach ($parts as $part) {
            if (!is_array($array) || !array_key_exists($part, $array)) {
                return $default;
            }
            $array = $array[$part];
        }

        return $array;
    }

    public static function set(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $array = &self::$items;

        while (count($parts) > 1) {
            $part = array_shift($parts);
            if (!isset($array[$part]) || !is_array($array[$part])) {
                $array[$part] = [];
            }
            $array = &$array[$part];
        }

        $array[array_shift($parts)] = $value;
    }
}

