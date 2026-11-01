<?php

declare(strict_types=1);

namespace App\Storage;

class ImageProcessor
{
    public function generateThumbnail(string $sourcePath, string $targetPath, int $width = 200, int $height = 200): bool
    {
        if (!file_exists($sourcePath)) {
            return false;
        }

        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            if (!mkdir($dir, 0755, true) && !is_dir($dir)) {
                return false;
            }
        }

        return $this->resizeTo($sourcePath, $targetPath, $width, $height);
    }

    public function resize(string $filePath, int $width, int $height): bool
    {
        return $this->resizeTo($filePath, $filePath, $width, $height);
    }

    public function thumbnail(string $filePath, int $width, int $height): bool
    {
        return $this->resize($filePath, $width, $height);
    }

    public function watermark(string $filePath, string $text): bool
    {
        if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
            return false;
        }

        $image = $this->load($filePath);
        if ($image === null) {
            return false;
        }

        $color = imagecolorallocatealpha($image, 255, 255, 255, 35);
        if ($color === false) {
            $color = 0;
        }
        $x = max(4, imagesx($image) - imagefontwidth(3) * strlen($text) - 6);
        $y = max(4, imagesy($image) - imagefontheight(3) - 6);
        imagestring($image, 3, $x, $y, $text, $color);
        $saved = $this->save($image, $filePath);
        imagedestroy($image);
        return $saved;
    }

    public function convertToWebp(string $sourcePath, string $targetPath, int $quality = 85): bool
    {
        $dir = dirname($targetPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $image = $this->load($sourcePath);
        if ($image !== null && function_exists('imagewebp')) {
            $saved = imagewebp($image, $targetPath, max(1, min($quality, 100)));
            imagedestroy($image);
            return $saved;
        }

        if ($image !== null) {
            $saved = function_exists('imagejpeg')
                ? imagejpeg($image, $targetPath, max(1, min($quality, 100)))
                : imagepng($image, $targetPath);
            imagedestroy($image);
            return $saved;
        }

        return false;
    }

    public function convertToAvif(string $sourcePath, string $targetPath, int $quality = 75): bool
    {
        $image = $this->load($sourcePath);
        if ($image === null || !function_exists('imageavif')) {
            return false;
        }

        $dir = dirname($targetPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            imagedestroy($image);
            return false;
        }

        $saved = imageavif($image, $targetPath, max(1, min($quality, 100)));
        imagedestroy($image);
        return $saved;
    }

    public static function getCdnUrl(string $relativePath, ?string $cdnDomain = null): string
    {
        $domain = $cdnDomain ?? ($_ENV['CDN_DOMAIN'] ?? '');
        $path = ltrim($relativePath, '/');
        if (!empty($domain)) {
            $base = rtrim($domain, '/');
            return "{$base}/{$path}";
        }

        return "/{$path}";
    }

    public static function generateSignedUrl(string $relativePath, int $ttlSeconds = 3600, ?string $secretKey = null): string
    {
        $key = \App\Security\Encryption::deriveKey('image:signed-url:v1', $secretKey);
        $expires = time() + $ttlSeconds;
        $path = '/' . ltrim($relativePath, '/');
        $signature = hash_hmac('sha256', "{$path}:{$expires}", $key);

        return "{$path}?expires={$expires}&signature={$signature}";
    }

    public static function verifySignedUrl(string $relativePath, int $expires, string $signature, ?string $secretKey = null): bool
    {
        if (time() > $expires) {
            return false;
        }

        $key = \App\Security\Encryption::deriveKey('image:signed-url:v1', $secretKey);
        $path = '/' . ltrim($relativePath, '/');
        $expected = hash_hmac('sha256', "{$path}:{$expires}", $key);

        return hash_equals($expected, $signature);
    }

    public function generateVariantSizes(string $sourcePath, string $targetDir): array
    {
        $variants = ['webp' => [], 'avif' => []];
        $baseName = pathinfo($sourcePath, PATHINFO_FILENAME);

        foreach ([320, 640, 1280] as $width) {
            $webpPath = "{$targetDir}/{$baseName}-{$width}.webp";
            if ($this->generateThumbnail($sourcePath, $webpPath, $width, $width)) {
                $variants['webp'][$width] = $webpPath;
            }

            $avifPath = "{$targetDir}/{$baseName}-{$width}.avif";
            $resizedPath = "{$targetDir}/{$baseName}-{$width}.png";
            if ($this->generateThumbnail($sourcePath, $resizedPath, $width, $width) && $this->convertToAvif($resizedPath, $avifPath)) {
                $variants['avif'][$width] = $avifPath;
            }
            if (is_file($resizedPath)) {
                unlink($resizedPath);
            }
        }

        return $variants;
    }

    public function generateLqip(string $sourcePath, int $size = 16): ?string
    {
        if (!is_file($sourcePath) || !extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            return null;
        }

        $source = $this->load($sourcePath);
        if ($source === null) {
            return null;
        }

        $size = max(1, $size);
        $target = imagecreatetruecolor($size, $size);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));

        ob_start();
        $raw = false;
        $mime = 'image/png';
        try {
            if (function_exists('imagewebp')) {
                imagewebp($target, null, 20);
                $mime = 'image/webp';
            } elseif (function_exists('imagejpeg')) {
                imagejpeg($target, null, 20);
                $mime = 'image/jpeg';
            } else {
                imagepng($target);
                $mime = 'image/png';
            }
            $raw = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        imagedestroy($source);
        imagedestroy($target);

        if ($raw === false || $raw === '') {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    public function optimize(string $filePath): bool
    {
        return file_exists($filePath);
    }

    private function resizeTo(string $sourcePath, string $targetPath, int $width, int $height): bool
    {
        if ($width < 1 || $height < 1) {
            return false;
        }

        if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
            if (!is_file($sourcePath) || @getimagesize($sourcePath) === false) {
                return false;
            }
            try {
                $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
                \App\Security\FileUploadSanitizer::inspectBinaryContent((string)file_get_contents($sourcePath), $ext);
            } catch (\Throwable) {
                return false;
            }
            if ($sourcePath !== $targetPath) {
                return copy($sourcePath, $targetPath);
            }
            return true;
        }

        $source = $this->load($sourcePath);
        if ($source === null) {
            return false;
        }

        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $copied = imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
        $saved = $copied && $this->save($target, $targetPath);
        imagedestroy($source);
        imagedestroy($target);
        return $saved;
    }

    private function load(string $filePath): ?\GdImage
    {
        if (!is_file($filePath) || !extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
            return null;
        }

        $contents = file_get_contents($filePath);
        if ($contents === false) {
            return null;
        }

        if (!function_exists('getimagesizefromstring') || getimagesizefromstring($contents) === false) {
            return null;
        }

        $image = imagecreatefromstring($contents);
        return $image instanceof \GdImage ? $image : null;
    }

    private function save(\GdImage $image, string $filePath): bool
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        return match ($extension) {
            'png' => imagepng($image, $filePath),
            'gif' => function_exists('imagegif') ? imagegif($image, $filePath) : imagepng($image, $filePath),
            'webp' => function_exists('imagewebp') ? imagewebp($image, $filePath, 85) : imagepng($image, $filePath),
            'avif' => function_exists('imageavif') && imageavif($image, $filePath, 75),
            default => function_exists('imagejpeg') ? imagejpeg($image, $filePath, 88) : imagepng($image, $filePath),
        };
    }
}
