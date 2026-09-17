<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Exceptions\ConfigurationException;
use App\Exceptions\DatabaseConnectionException;
use PHPUnit\Framework\TestCase;

final class ConnectionFallbackTest extends TestCase
{
    public function testConnectionDoesNotFallbackToSqliteOnInvalidCredentials(): void
    {
        $this->expectException(DatabaseConnectionException::class);

        $conn = new Connection([
            'driver' => 'mariadb',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'manux_nonexistent_xyz',
            'username' => 'invalid_user_never_exists',
            'password' => 'wrong_pass',
        ]);
        $conn->getPdo();
    }

    public function testConnectionDoesNotFallbackToSqliteOnUnreachableHost(): void
    {
        $this->expectException(DatabaseConnectionException::class);

        $conn = new Connection([
            'driver' => 'mariadb',
            'host' => '127.0.0.1',
            'port' => 59999,
            'database' => 'manux',
            'username' => 'forum_user',
            'password' => 'forum_secret',
        ]);
        $conn->getPdo();
    }

    public function testDeprecatedFallbackEnvThrowsConfigurationException(): void
    {
        $orig = $_ENV['DB_FALLBACK_SQLITE'] ?? null;
        try {
            $_ENV['DB_FALLBACK_SQLITE'] = 'true';

            $this->expectException(ConfigurationException::class);
            $this->expectExceptionMessage('Automatic SQLite fallback via DB_FALLBACK_SQLITE has been removed');

            new Connection();
        } finally {
            if ($orig !== null) {
                $_ENV['DB_FALLBACK_SQLITE'] = $orig;
            } else {
                unset($_ENV['DB_FALLBACK_SQLITE']);
            }
        }
    }

    public function testExplicitSqliteConfigurationWorksWhenSelected(): void
    {
        $tempDb = sys_get_temp_dir() . '/explicit_sqlite_' . uniqid() . '.sqlite';
        try {
            $connection = new Connection([
                'driver' => 'sqlite',
                'database' => $tempDb,
            ]);

            self::assertSame('sqlite', $connection->getDriver());
            self::assertTrue($connection->getPdo()->query('SELECT 1')->fetchColumn() == 1);
        } finally {
            if (file_exists($tempDb)) {
                @unlink($tempDb);
            }
        }
    }
}
