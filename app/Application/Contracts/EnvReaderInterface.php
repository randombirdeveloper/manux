<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use UnitEnum;

interface EnvReaderInterface
{
    public function string(string $key, string $default = ''): string;

    public function bool(string $key, bool $default = false): bool;

    public function int(string $key, int $default = 0): int;

    public function enum(string $key, string $enumClass, ?UnitEnum $default = null): ?UnitEnum;

    public function requireString(string $key): string;

    public function requireBool(string $key): bool;

    public function requireInt(string $key): int;
}
