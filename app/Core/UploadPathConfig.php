<?php

declare(strict_types=1);

namespace App\Core;

final class UploadPathConfig
{
    public const AVATAR_DIR = 'uploads/users/avatars';
    public const COVER_DIR = 'uploads/users/covers';
    public const FOOTER_DIR = 'uploads/system/footer';

    public static function getAvatarDir(): string
    {
        return self::AVATAR_DIR;
    }

    public static function getAvatarDiskPath(): string
    {
        return Path::public(self::AVATAR_DIR);
    }

    public static function getAvatarUrl(?string $filename): string
    {
        if ($filename === null || $filename === '') {
            return '';
        }

        if (str_starts_with($filename, 'preset:')) {
            return '/assets/media/avatars/' . substr($filename, 7) . '.webp';
        }

        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://') || str_starts_with($filename, '/')) {
            return $filename;
        }

        return '/' . self::AVATAR_DIR . '/' . ltrim($filename, '/');
    }

    public static function getCoverDir(): string
    {
        return self::COVER_DIR;
    }

    public static function getCoverDiskPath(): string
    {
        return Path::public(self::COVER_DIR);
    }

    public static function getCoverUrl(?string $filename): ?string
    {
        if ($filename === null || $filename === '') {
            return null;
        }

        if (str_starts_with($filename, 'preset:')) {
            return '/assets/media/banners/' . substr($filename, 7) . '.webp';
        }

        if (str_starts_with($filename, 'http://') || str_starts_with($filename, 'https://') || str_starts_with($filename, '/')) {
            return $filename;
        }

        return '/' . self::COVER_DIR . '/' . ltrim($filename, '/');
    }

    public static function getFooterDir(): string
    {
        return self::FOOTER_DIR;
    }

    public static function getFooterDiskPath(): string
    {
        return Path::public(self::FOOTER_DIR);
    }

    public static function getFooterUrl(?string $filenameOrUrl): ?string
    {
        if ($filenameOrUrl === null || $filenameOrUrl === '') {
            return null;
        }

        if (str_starts_with($filenameOrUrl, 'http://') || str_starts_with($filenameOrUrl, 'https://') || str_starts_with($filenameOrUrl, '/')) {
            return $filenameOrUrl;
        }

        return '/' . self::FOOTER_DIR . '/' . ltrim($filenameOrUrl, '/');
    }
}
