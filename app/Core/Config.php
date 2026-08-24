<?php

declare(strict_types=1);

namespace App\Core;

class Config
{
    private static array $items = [];

    public static function load(string $configDir): void
    {
        if (!is_dir($configDir)) {
            return;
        }

        $files = glob($configDir . '/*.php');
        foreach ($files as $file) {
            $key = pathinfo($file, PATHINFO_FILENAME);
            self::$items[$key] = require $file;
        }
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

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return \App\Core\Config::get($key, $default);
    }
}

