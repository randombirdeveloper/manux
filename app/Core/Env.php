<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === '') {
            return $default;
        }
        return $val;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = self::get($key);
        if ($val === null) {
            return $default;
        }

        if (is_bool($val)) {
            return $val;
        }

        $lower = strtolower(trim((string)$val));
        if (in_array($lower, ['true', '1', 'yes', 'on'], true)) {
            return true;
        }
        if (in_array($lower, ['false', '0', 'no', 'off'], true)) {
            return false;
        }

        return $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $val = self::get($key);
        if ($val === null || $val === '') {
            return $default;
        }
        return (int)$val;
    }

    public static function string(string $key, string $default = ''): string
    {
        $val = self::get($key);
        if ($val === null) {
            return $default;
        }
        return (string)$val;
    }
}
