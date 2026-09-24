<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Config\DatabaseConfigResolver;
use App\Exceptions\ConfigurationException;
use PHPUnit\Framework\TestCase;

final class DatabaseConfigResolverTest extends TestCase
{
    private array $envBackup = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->envBackup = [
            'DB_CONNECTION' => $_ENV['DB_CONNECTION'] ?? null,
            'DB_DRIVER' => $_ENV['DB_DRIVER'] ?? null,
            'DB_FALLBACK_SQLITE' => $_ENV['DB_FALLBACK_SQLITE'] ?? null,
        ];
    }

    protected function tearDown(): void
    {
        foreach ($this->envBackup as $key => $val) {
            if ($val === null) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($key);
            } else {
                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
                putenv("{$key}={$val}");
            }
        }
        parent::tearDown();
    }

    public function testNormalizeDriverFamily(): void
    {
        self::assertSame('mysql', DatabaseConfigResolver::normalizeDriverFamily('mariadb'));
        self::assertSame('mysql', DatabaseConfigResolver::normalizeDriverFamily('mysql'));
        self::assertSame('mysql', DatabaseConfigResolver::normalizeDriverFamily('MARIADB'));
        self::assertSame('sqlite', DatabaseConfigResolver::normalizeDriverFamily('sqlite'));
        self::assertSame('sqlite', DatabaseConfigResolver::normalizeDriverFamily('memory'));
        self::assertSame('pgsql', DatabaseConfigResolver::normalizeDriverFamily('pgsql'));
    }

    public function testResolveDefaultDriver(): void
    {
        $_ENV['DB_CONNECTION'] = 'sqlite';
        unset($_ENV['DB_DRIVER']);
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DRIVER');

        self::assertSame('sqlite', DatabaseConfigResolver::resolveDefaultDriver());

        unset($_ENV['DB_CONNECTION']);
        $_ENV['DB_DRIVER'] = 'mariadb';
        putenv('DB_CONNECTION');
        putenv('DB_DRIVER=mariadb');

        self::assertSame('mariadb', DatabaseConfigResolver::resolveDefaultDriver());
    }

    public function testDriverMismatchThrowsConfigurationException(): void
    {
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_ENV['DB_DRIVER'] = 'mariadb';
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DRIVER=mariadb');

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('errors.database_driver_mismatch');

        DatabaseConfigResolver::validateDriverAgreement();
    }

    public function testFallbackSqliteThrowsConfigurationException(): void
    {
        $_ENV['DB_FALLBACK_SQLITE'] = 'true';
        putenv('DB_FALLBACK_SQLITE=true');

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Automatic SQLite fallback via DB_FALLBACK_SQLITE has been removed');

        DatabaseConfigResolver::resolve();
    }

    public function testResolveReturnsStructuredArray(): void
    {
        $_ENV['DB_CONNECTION'] = 'sqlite';
        $_ENV['DB_DRIVER'] = 'sqlite';
        putenv('DB_CONNECTION=sqlite');
        putenv('DB_DRIVER=sqlite');

        $config = DatabaseConfigResolver::resolve();

        self::assertIsArray($config);
        self::assertSame('sqlite', $config['default']);
        self::assertArrayHasKey('connections', $config);
        self::assertArrayHasKey('mariadb', $config['connections']);
        self::assertArrayHasKey('sqlite', $config['connections']);
        self::assertArrayHasKey('statement_cache_size', $config);
    }
}
