<?php

declare(strict_types=1);

namespace App\Core;

use App\Application\Contracts\EnvReaderInterface;
use RuntimeException;
use UnitEnum;

final class EnvReader implements EnvReaderInterface
{
    public function string(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }

        return (string)$val;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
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

    public function int(string $key, int $default = 0): int
    {
        $val = $_ENV[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }

        return (int)$val;
    }

    public function enum(string $key, string $enumClass, ?UnitEnum $default = null): ?UnitEnum
    {
        $val = $this->string($key, '');
        if ($val === '') {
            return $default;
        }

        if (method_exists($enumClass, 'tryFrom')) {
            $matched = $enumClass::tryFrom($val);
            if ($matched instanceof UnitEnum) {
                return $matched;
            }
        }

        if (method_exists($enumClass, 'cases')) {
            foreach ($enumClass::cases() as $case) {
                if ($case->name === $val || (isset($case->value) && $case->value === $val)) {
                    return $case;
                }
            }
        }

        return $default;
    }

    public function requireString(string $key): string
    {
        $val = $this->string($key, '');
        if ($val === '') {
            throw new RuntimeException("Required environment configuration '{$key}' is missing or empty.");
        }

        return $val;
    }

    public function requireBool(string $key): bool
    {
        $raw = $_ENV[$key] ?? getenv($key);
        if ($raw === false || $raw === null || $raw === '') {
            throw new RuntimeException("Required boolean environment configuration '{$key}' is missing.");
        }

        return $this->bool($key);
    }

    public function requireInt(string $key): int
    {
        $raw = $_ENV[$key] ?? getenv($key);
        if ($raw === false || $raw === null || $raw === '') {
            throw new RuntimeException("Required integer environment configuration '{$key}' is missing.");
        }

        return $this->int($key);
    }
}
