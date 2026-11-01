<?php

declare(strict_types=1);

namespace App\Database\Dialects;

use App\Domain\Enums\DatabaseDriver;
use PDO;

final class DialectFactory
{
    public static function create(string|DatabaseDriver $driver): DialectInterface
    {
        $resolved = $driver instanceof DatabaseDriver
            ? $driver
            : DatabaseDriver::fromValue($driver);

        if ($resolved->isFallbackDriver()) {
            return new SqliteDialect();
        }

        return new MariaDbDialect();
    }

    public static function fromPdo(object $pdo): DialectInterface
    {
        if (method_exists($pdo, 'getAttribute')) {
            try {
                $driverName = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driverName !== '') {
                    return self::create(DatabaseDriver::resolveFamily($driverName));
                }
            } catch (\Throwable) {
                $driverName = '';
            }
        }

        if ($pdo instanceof \App\Database\MemoryPdo) {
            return new SqliteDialect();
        }

        return new MariaDbDialect();
    }
}
