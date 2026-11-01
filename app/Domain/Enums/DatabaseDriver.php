<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum DatabaseDriver: string
{
    case MARIADB = 'mariadb';
    case MYSQL = 'mysql';
    case SQLITE = 'sqlite';
    case MEMORY = 'memory';

    public static function fromValue(string $value): self
    {
        $resolved = self::tryFromValue($value);
        if ($resolved === null) {
            throw new InvalidArgumentException("Unsupported database driver: {$value}");
        }

        return $resolved;
    }

    public static function tryFromValue(?string $value): ?self
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === '') {
            return null;
        }

        if ($normalized === 'pdo') {
            return self::MARIADB;
        }

        return self::tryFrom($normalized);
    }

    public static function resolveFamily(?string $value): self
    {
        $driver = self::tryFromValue($value) ?? self::MARIADB;

        return $driver->isFallbackDriver() ? self::SQLITE : self::MARIADB;
    }

    public static function fromPdo(object $pdo): self
    {
        try {
            $driverName = method_exists($pdo, 'getAttribute') ? (string)$pdo->getAttribute(16) : self::MARIADB->value;
        } catch (\Throwable) {
            $driverName = self::MARIADB->value;
        }

        return self::resolveFamily($driverName);
    }

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    public function isMariaDbFamily(): bool
    {
        return $this === self::MARIADB || $this === self::MYSQL;
    }

    public function isFallbackDriver(): bool
    {
        return $this === self::SQLITE || $this === self::MEMORY;
    }

    public function isInMemory(): bool
    {
        return $this === self::MEMORY;
    }

    public function displayHost(string $configuredHost = '127.0.0.1'): string
    {
        if ($this->isFallbackDriver()) {
            return strtoupper($this->value);
        }

        return $configuredHost !== '' ? $configuredHost : '127.0.0.1';
    }

    public function displayDatabase(string $configuredDatabase = ''): string
    {
        if ($configuredDatabase !== '') {
            return $configuredDatabase;
        }

        return $this->isFallbackDriver() ? 'storage/database.sqlite' : '';
    }
}
