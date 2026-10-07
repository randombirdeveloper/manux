<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Infrastructure\Services\AdminLoginPosterStorage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AdminLoginPosterStorageTest extends TestCase
{
    private string $tempSeedDir;
    private string $tempUploadDir;
    private AdminLoginPosterStorage $storage;
    private string $validPngData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validPngData = (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->tempSeedDir = sys_get_temp_dir() . '/test_login_seeds_' . bin2hex(random_bytes(4));
        $this->tempUploadDir = sys_get_temp_dir() . '/test_login_uploads_' . bin2hex(random_bytes(4));
        mkdir($this->tempSeedDir, 0777, true);
        mkdir($this->tempUploadDir, 0777, true);

        file_put_contents($this->tempSeedDir . '/seed_1.png', $this->validPngData);

        $this->storage = new AdminLoginPosterStorage($this->tempSeedDir, $this->tempUploadDir);
    }

    protected function tearDown(): void
    {
        $this->cleanDir($this->tempSeedDir);
        $this->cleanDir($this->tempUploadDir);
        parent::tearDown();
    }

    private function cleanDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = glob($dir . '/*');
        if ($files !== false) {
            foreach ($files as $f) {
                if (is_file($f)) {
                    unlink($f);
                }
            }
        }
        @rmdir($dir);
    }

    public function testGetSeedPostersReturnsPopulatedArray(): void
    {
        $seeds = $this->storage->getSeedPosters();
        $this->assertNotEmpty($seeds);
        $this->assertStringContainsString('seed_1.png', $seeds[0]);
    }

    public function testValidatePosterFileExists(): void
    {
        $this->assertTrue($this->storage->validatePosterFileExists('/assets/admin_login/posters/seeds/seed_1.png'));
        $this->assertFalse($this->storage->validatePosterFileExists('/assets/admin_login/posters/seeds/non_existent.webp'));
    }

    public function testUploadPosterSucceedsForValidImage(): void
    {
        $tempImg = sys_get_temp_dir() . '/upload_test.png';
        file_put_contents($tempImg, $this->validPngData);

        $result = $this->storage->uploadPoster($tempImg, 'upload_test.png');
        $this->assertArrayHasKey('url', $result);
        $this->assertSame('user', $result['type']);
        $this->assertTrue($this->storage->validatePosterFileExists($result['url']));

        $deleted = $this->storage->deleteUserPoster($result['url']);
        $this->assertTrue($deleted);
        $this->assertFalse($this->storage->validatePosterFileExists($result['url']));

        if (is_file($tempImg)) {
            unlink($tempImg);
        }
    }

    public function testUploadPosterThrowsOnInvalidMime(): void
    {
        $tempTxt = sys_get_temp_dir() . '/not_an_image.txt';
        file_put_contents($tempTxt, 'just text content');

        $this->expectException(InvalidArgumentException::class);
        try {
            $this->storage->uploadPoster($tempTxt, 'not_an_image.txt');
        } finally {
            if (is_file($tempTxt)) {
                unlink($tempTxt);
            }
        }
    }
}
