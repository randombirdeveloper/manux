<?php

declare(strict_types=1);

namespace Tests\Integration\Storage;

use App\Storage\ImageProcessor;
use PHPUnit\Framework\TestCase;

class LqipProcessorIntegrationTest extends TestCase
{
    private ImageProcessor $processor;
    private string $tempImage;

    protected function setUp(): void
    {
        $this->processor = new ImageProcessor();
        $this->tempImage = sys_get_temp_dir() . '/lqip_test_' . uniqid() . '.png';

        if (extension_loaded('gd') && function_exists('imagecreatetruecolor')) {
            $img = imagecreatetruecolor(200, 200);
            $bg = imagecolorallocate($img, 100, 150, 200);
            imagefill($img, 0, 0, $bg !== false ? $bg : 0);
            imagepng($img, $this->tempImage);
            imagedestroy($img);
        }
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tempImage)) {
            @unlink($this->tempImage);
        }
    }

    public function testGenerateLqipReturnsValidDataUri(): void
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension not available');
        }

        $lqip = $this->processor->generateLqip($this->tempImage, 16);
        $this->assertNotNull($lqip);
        $this->assertStringStartsWith('data:image/', $lqip);
        $this->assertStringContainsString(';base64,', $lqip);
    }

    public function testGenerateLqipReturnsNullOnNonExistentFile(): void
    {
        $lqip = $this->processor->generateLqip('/non/existent/image.png');
        $this->assertNull($lqip);
    }
}
