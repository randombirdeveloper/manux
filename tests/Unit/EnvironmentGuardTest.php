<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\EnvReader;
use App\Core\Security\EnvironmentGuard;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EnvironmentGuardTest extends TestCase
{
    private array $originalEnv;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalEnv = $_ENV;
    }

    protected function tearDown(): void
    {
        $_ENV = $this->originalEnv;
        parent::tearDown();
    }

    public function testLocalEnvironmentDoesNotEnforceProductionSecrets(): void
    {
        $_ENV['APP_ENV'] = 'local';
        $_ENV['APP_KEY'] = '';
        $_ENV['CORS_ALLOWED_ORIGINS'] = '*';

        $guard = new EnvironmentGuard(new EnvReader());
        $guard->validate();

        self::assertTrue(true);
    }

    public function testProductionEnvironmentThrowsOnMissingAppKey(): void
    {
        $_ENV['APP_ENV'] = 'production';
        $_ENV['APP_KEY'] = '';
        $_ENV['JWT_SECRET'] = 'some-secret-key-32-chars-length!';
        $_ENV['DB_PASSWORD'] = 'some-db-pass';
        $_ENV['CORS_ALLOWED_ORIGINS'] = 'https://forum.example.com';

        $guard = new EnvironmentGuard(new EnvReader());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Production environment requires a non-empty 'APP_KEY'.");

        $guard->validate();
    }

    public function testProductionEnvironmentThrowsOnWildcardCors(): void
    {
        $_ENV['APP_ENV'] = 'production';
        $_ENV['APP_KEY'] = 'valid-app-key-1234567890';
        $_ENV['JWT_SECRET'] = 'some-secret-key-32-chars-length!';
        $_ENV['DB_PASSWORD'] = 'some-db-pass';
        $_ENV['CORS_ALLOWED_ORIGINS'] = '*';

        $guard = new EnvironmentGuard(new EnvReader());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Production environment does not allow wildcard or empty 'CORS_ALLOWED_ORIGINS'.");

        $guard->validate();
    }

    public function testProductionEnvironmentPassesWithValidConfiguration(): void
    {
        $_ENV['APP_ENV'] = 'production';
        $_ENV['APP_KEY'] = 'valid-app-key-1234567890';
        $_ENV['JWT_SECRET'] = 'some-secret-key-32-chars-length!';
        $_ENV['DB_PASSWORD'] = 'some-db-pass';
        $_ENV['CORS_ALLOWED_ORIGINS'] = 'https://forum.example.com,https://app.example.com';
        $_ENV['MERCURE_ENABLED'] = 'false';
        $_ENV['FILESYSTEM_DRIVER'] = 'local';

        $guard = new EnvironmentGuard(new EnvReader());
        $guard->validate();

        self::assertTrue(true);
    }
}
