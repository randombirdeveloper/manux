<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Logging\handlers\JsonStreamHandler;
use App\Logging\handlers\StreamHandler;
use App\Logging\Logger;
use PHPUnit\Framework\TestCase;

final class JsonLoggingTest extends TestCase
{
    private string $tempLogFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempLogFile = sys_get_temp_dir() . '/test_structured_log_' . bin2hex(random_bytes(6)) . '.json';
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempLogFile)) {
            @unlink($this->tempLogFile);
        }
        parent::tearDown();
    }

    public function testJsonStreamHandlerFiltersByMinLevel(): void
    {
        $handler = new JsonStreamHandler($this->tempLogFile, 'warning');

        $handler->handle('debug', 'Debug message');
        $handler->handle('info', 'Info message');
        self::assertFileDoesNotExist($this->tempLogFile);

        $handler->handle('warning', 'Warning message', ['tenant_id' => 'tenant-1']);
        self::assertFileExists($this->tempLogFile);

        $content = (string)file_get_contents($this->tempLogFile);
        $record = json_decode(trim($content), true);

        self::assertSame('WARNING', $record['level']);
        self::assertSame('Warning message', $record['message']);
        self::assertSame('tenant-1', $record['tenant_id']);
    }

    public function testJsonStreamHandlerRotatingDaily(): void
    {
        $baseFile = sys_get_temp_dir() . '/test_rotate_' . bin2hex(random_bytes(4)) . '.json';
        $handler = new JsonStreamHandler($baseFile, 'debug', true);

        $expectedPath = sys_get_temp_dir() . '/test_rotate_' . pathinfo($baseFile, PATHINFO_FILENAME) . '-' . date('Y-m-d') . '.json';
        $handler->handle('info', 'Rotation test message');

        $actualStream = $handler->getStream();
        self::assertStringContainsString(date('Y-m-d'), $actualStream);
        self::assertFileExists($actualStream);

        @unlink($actualStream);
    }

    public function testLoggerCreateJsonFactory(): void
    {
        $logger = Logger::createJson($this->tempLogFile, 'info');
        $logger->setCorrelationId('corr-999');

        $logger->debug('Ignored debug');
        self::assertFileDoesNotExist($this->tempLogFile);

        $logger->info('Allowed info', ['extra' => 'val']);
        self::assertFileExists($this->tempLogFile);

        $content = (string)file_get_contents($this->tempLogFile);
        $record = json_decode(trim($content), true);

        self::assertSame('INFO', $record['level']);
        self::assertSame('corr-999', $record['correlation_id']);
        self::assertSame('val', $record['context']['extra']);
    }
}
