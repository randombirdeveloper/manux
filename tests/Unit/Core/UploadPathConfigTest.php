<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\UploadPathConfig;
use PHPUnit\Framework\TestCase;

final class UploadPathConfigTest extends TestCase
{
    public function testAvatarUrlGeneration(): void
    {
        self::assertSame('', UploadPathConfig::getAvatarUrl(null));
        self::assertSame('', UploadPathConfig::getAvatarUrl(''));
        self::assertSame('/uploads/users/avatars/avatar_1_test.webp', UploadPathConfig::getAvatarUrl('avatar_1_test.webp'));
        self::assertSame('https://example.com/avatar.png', UploadPathConfig::getAvatarUrl('https://example.com/avatar.png'));
        self::assertSame('/custom/path.png', UploadPathConfig::getAvatarUrl('/custom/path.png'));
    }

    public function testCoverUrlGeneration(): void
    {
        self::assertNull(UploadPathConfig::getCoverUrl(null));
        self::assertNull(UploadPathConfig::getCoverUrl(''));
        self::assertSame('/uploads/users/covers/cover_1_test.webp', UploadPathConfig::getCoverUrl('cover_1_test.webp'));
        self::assertSame('https://example.com/cover.jpg', UploadPathConfig::getCoverUrl('https://example.com/cover.jpg'));
    }

    public function testFooterUrlGeneration(): void
    {
        self::assertNull(UploadPathConfig::getFooterUrl(null));
        self::assertNull(UploadPathConfig::getFooterUrl(''));
        self::assertSame('/uploads/system/footer/footer_bg.webp', UploadPathConfig::getFooterUrl('footer_bg.webp'));
        self::assertSame('https://example.com/footer.jpg', UploadPathConfig::getFooterUrl('https://example.com/footer.jpg'));
        self::assertSame('/assets/images/footer.png', UploadPathConfig::getFooterUrl('/assets/images/footer.png'));
    }

    public function testDiskPaths(): void
    {
        self::assertStringEndsWith('uploads/users/avatars', UploadPathConfig::getAvatarDiskPath());
        self::assertStringEndsWith('uploads/users/covers', UploadPathConfig::getCoverDiskPath());
        self::assertStringEndsWith('uploads/system/footer', UploadPathConfig::getFooterDiskPath());
    }
}
