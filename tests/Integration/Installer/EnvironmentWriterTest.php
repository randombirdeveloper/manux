<?php

declare(strict_types=1);

namespace Tests\Integration\Installer;

use App\Installer\Services\EnvironmentWriter;
use PHPUnit\Framework\TestCase;

final class EnvironmentWriterTest extends TestCase
{
    private string $tempEnvFile;
    private EnvironmentWriter $writer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempEnvFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'env_writer_test_' . bin2hex(random_bytes(6)) . '.env';
        $this->writer = new EnvironmentWriter();
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempEnvFile)) {
            @unlink($this->tempEnvFile);
        }
        parent::tearDown();
    }

    public function testGeneratesValidProductionEnvironmentFile(): void
    {
        $params = [
            'app_name' => 'Test Community Forum',
            'app_url' => 'https://community.test',
            'locale' => 'en',
            'db_connection' => 'mariadb',
            'db_host' => '127.0.0.1',
            'db_port' => 3306,
            'db_name' => 'test_forum_db',
            'db_user' => 'test_user',
            'db_pass' => 'super_secret_password_123',
        ];

        $result = $this->writer->generate($params, $this->tempEnvFile);
        self::assertTrue($result);
        self::assertFileExists($this->tempEnvFile);

        $content = (string)file_get_contents($this->tempEnvFile);
        self::assertStringContainsString('APP_NAME="Test Community Forum"', $content);
        self::assertStringContainsString('APP_ENV=production', $content);
        self::assertStringContainsString('APP_DEBUG=false', $content);
        self::assertStringContainsString('APP_KEY="base64:', $content);
        self::assertStringContainsString('JWT_SECRET="', $content);
        self::assertStringContainsString('CACHE_DRIVER=file', $content);
        self::assertStringContainsString('QUEUE_DRIVER=file', $content);
        self::assertStringContainsString('SEARCH_DRIVER=sql', $content);
        self::assertStringContainsString('BROADCAST_DRIVER=disabled', $content);
        self::assertStringContainsString('FILESYSTEM_DISK=local', $content);
        self::assertStringContainsString('DB_DATABASE=test_forum_db', $content);
        self::assertStringContainsString('DB_USERNAME=test_user', $content);
    }
}
