<?php

declare(strict_types=1);

namespace Tests\Integration\Queue;

use App\Core\Container;
use App\Queue\Jobs\ProcessMediaUploadJob;
use App\Storage\FilesystemInterface;
use App\Storage\ImageProcessor;
use PHPUnit\Framework\TestCase;

final class ProcessMediaUploadJobIntegrationTest extends TestCase
{
    private string $tempDir;
    private Container $container;

    protected function setUp(): void
    {
        $this->container = Container::getInstance();
        $this->container->singleton(ImageProcessor::class, fn () => new ImageProcessor());

        $this->tempDir = sys_get_temp_dir() . '/forumm_job_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = glob($this->tempDir . '/*');
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        unlink($file);
                    }
                }
            }
            rmdir($this->tempDir);
        }
    }

    private function createSamplePng(string $fileName): string
    {
        $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $path = $this->tempDir . '/' . $fileName;
        file_put_contents($path, $pngData);
        return $path;
    }

    public function testProcessLocalFileExecutesWithoutThrowingAndGeneratesThumbnail(): void
    {
        $path = $this->createSamplePng('user_avatar.png');

        $job = new ProcessMediaUploadJob($path);
        $job->handle();

        $thumbPath = $this->tempDir . '/user_avatar_thumb.png';
        self::assertFileExists($thumbPath);
    }

    public function testProcessRemoteFileDownloadsProcessesAndUploadsVariants(): void
    {
        $pngData = (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $uploadedFiles = [];
        $fakeFilesystem = new class ($pngData, $uploadedFiles) implements FilesystemInterface {
            public function __construct(private string $initialData, public array &$uploadedFiles)
            {
            }
            public function put(string $path, string $content): bool
            {
                $this->uploadedFiles[$path] = $content;
                return true;
            }
            public function get(string $path): ?string
            {
                return $path === 'remote/avatar.png' ? $this->initialData : null;
            }
            public function delete(string $path): bool
            {
                return true;
            }
            public function exists(string $path): bool
            {
                return true;
            }
            public function url(string $path): string
            {
                return '/' . $path;
            }
            public function temporaryUrl(string $path, int $expiresInSeconds = 3600): string
            {
                return '/' . $path;
            }
        };

        $this->container->instance(FilesystemInterface::class, $fakeFilesystem);

        $job = new ProcessMediaUploadJob('remote/avatar.png');
        $job->handle();

        self::assertArrayHasKey('remote/avatar.png', $uploadedFiles);
        self::assertArrayHasKey('remote/avatar_thumb.png', $uploadedFiles);
    }
}
