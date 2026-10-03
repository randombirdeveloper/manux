<?php

declare(strict_types=1);

namespace Tests\Integration\Services;

use App\Application\DTOs\EditorMedia;
use App\Exceptions\ValidationException;
use App\Infrastructure\Services\Media\RemoteImageImporter;
use PHPUnit\Framework\TestCase;

final class RemoteImageImporterIntegrationTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/test_importer_' . bin2hex(random_bytes(4));
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0775, true);
        }
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            if ($files !== false) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }
            @rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    public function testRejectsInvalidUrl(): void
    {
        $importer = new RemoteImageImporter($this->tempDir);
        $this->expectException(ValidationException::class);
        $importer->import('not-a-url');
    }

    public function testRejectsHttpNonSslUrl(): void
    {
        $importer = new RemoteImageImporter($this->tempDir);
        $this->expectException(ValidationException::class);
        $importer->import('http://example.com/image.png');
    }

    public function testRejectsPrivateIp(): void
    {
        $importer = new RemoteImageImporter($this->tempDir);
        $this->expectException(ValidationException::class);
        $importer->import('https://127.0.0.1/test.png');
    }

    public function testRejectsLocalhost(): void
    {
        $importer = new RemoteImageImporter($this->tempDir);
        $this->expectException(ValidationException::class);
        $importer->import('https://localhost/test.png');
    }
}
