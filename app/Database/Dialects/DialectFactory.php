<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use InvalidArgumentException;

final class DialectFactory
{
    public static function create(string $driver): DialectInterface
    {
        $d = strtolower(trim($driver));

        if ($d === 'sqlite' || $d === 'memory') {
            return new SqliteDialect();
        }

        if ($d === 'mariadb' || $d === 'mysql' || $d === 'pdo') {
            return new MariaDbDialect();
        }

        throw new InvalidArgumentException("Unsupported database driver for dialect: {$driver}");
    }
}
