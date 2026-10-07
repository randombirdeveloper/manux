<?php

declare(strict_types=1);

namespace Marketplace\Infrastructure;

use PDO;

final class MarketplaceDatabase
{
    private static ?PDO $instance = null;

    public static function getConnection(?string $dsn = null, ?string $user = null, ?string $password = null): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $defaultDsn = getenv('MARKETPLACE_DB_DSN') ?: 'sqlite::memory:';
        $defaultUser = getenv('MARKETPLACE_DB_USER') ?: null;
        $defaultPassword = getenv('MARKETPLACE_DB_PASSWORD') ?: null;

        $targetDsn = $dsn ?? $defaultDsn;
        $targetUser = $user ?? $defaultUser;
        $targetPassword = $password ?? $defaultPassword;

        $pdo = new PDO($targetDsn, $targetUser, $targetPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        if (str_starts_with($targetDsn, 'sqlite')) {
            $pdo->exec('PRAGMA foreign_keys = ON;');
        }

        self::$instance = $pdo;
        return $pdo;
    }

    public static function setInstance(?PDO $pdo): void
    {
        self::$instance = $pdo;
    }
}
