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
            mkdir($dir, 0755, true);
        }

        // Mock thumbnail generation by copying file
        return copy($sourcePath, $targetPath);
    }

    public function optimize(string $filePath): bool
    {
        return file_exists($filePath);
    }
}
