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
            if ($sourcePath !== $targetPath && file_exists($sourcePath)) {
                return copy($sourcePath, $targetPath);
            }
            return file_exists($sourcePath);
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
            'gif' => imagegif($image, $filePath),
            'webp' => imagewebp($image, $filePath, 85),
            default => imagejpeg($image, $filePath, 88),
        };
    }
}
