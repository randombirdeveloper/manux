<?php

declare(strict_types=1);

namespace Tests\Integration\Storage;

use App\Storage\ImageProcessor;
use PHPUnit\Framework\TestCase;

final class ImageProcessorIntegrationTest extends TestCase
{
    private ImageProcessor $processor;
    private string $tempDir;

    protected function setUp(): void
    {
        $this->processor = new ImageProcessor();
        $this->tempDir = sys_get_temp_dir() . '/forumm_img_test_' . bin2hex(random_bytes(4));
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

    private function createSamplePng(): string
    {
        $pngData = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $path = $this->tempDir . '/sample_' . bin2hex(random_bytes(4)) . '.png';
        file_put_contents($path, $pngData);
        return $path;
    }

    public function testThumbnailGenerationProducesTargetFile(): void
    {
        $source = $this->createSamplePng();
        $target = $this->tempDir . '/thumb.png';

        $success = $this->processor->generateThumbnail($source, $target, 120, 120);

        self::assertTrue($success);
        self::assertFileExists($target);
    }

    public function testWatermarkGracefullyHandlesGdAvailability(): void
    {
        $source = $this->createSamplePng();

        $success = $this->processor->watermark($source, 'ForumWatermark');
        if (!extension_loaded('gd')) {
            self::assertFalse($success);
        } else {
            self::assertTrue($success);
        }
    }

    public function testWebpConversion(): void
    {
        if (!function_exists('imagewebp')) {
            self::markTestSkipped('GD imagewebp not supported in this environment');
        }

        $source = $this->createSamplePng();
        $target = $this->tempDir . '/converted.webp';

        $success = $this->processor->convertToWebp($source, $target, 80);

        self::assertTrue($success);
        self::assertFileExists($target);
    }

    public function testSignedUrlGenerationAndVerification(): void
    {
        $path = '/uploads/attachments/report.pdf';
        $secret = 'super-secret-image-key-12345';

        $signedUrl = ImageProcessor::generateSignedUrl($path, 300, $secret);

        self::assertStringStartsWith($path . '?', $signedUrl);
        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $query);

        self::assertArrayHasKey('expires', $query);
        self::assertArrayHasKey('signature', $query);

        $valid = ImageProcessor::verifySignedUrl($path, (int)$query['expires'], (string)$query['signature'], $secret);
        self::assertTrue($valid);

        $invalidSecret = ImageProcessor::verifySignedUrl($path, (int)$query['expires'], (string)$query['signature'], 'wrong-secret');
        self::assertFalse($invalidSecret);

        $expired = ImageProcessor::verifySignedUrl($path, time() - 10, (string)$query['signature'], $secret);
        self::assertFalse($expired);
    }

    public function testCdnUrlFormatting(): void
    {
        $local = ImageProcessor::getCdnUrl('attachments/photo.jpg', '');
        self::assertSame('/attachments/photo.jpg', $local);

        $cdn = ImageProcessor::getCdnUrl('attachments/photo.jpg', 'https://cdn.example.com');
        self::assertSame('https://cdn.example.com/attachments/photo.jpg', $cdn);
    }

    public function testVariantSizesGeneration(): void
    {
        $source = $this->createSamplePng();
        $variants = $this->processor->generateVariantSizes($source, $this->tempDir);

        self::assertIsArray($variants);
        self::assertArrayHasKey('webp', $variants);
        self::assertArrayHasKey('avif', $variants);

        if (function_exists('imagewebp')) {
            self::assertNotEmpty($variants['webp']);
        }
    }
}
