<?php

declare(strict_types=1);

namespace App\Application\Admin\Media;

use App\Application\Contracts\MediaManagerInterface;

final class MediaAdminService
{
    public function __construct(
        private readonly MediaManagerInterface $mediaManager
    ) {
    }

    public function getMediaFiles(): array
    {
        return $this->mediaManager->getMediaFiles();
    }

    public function getTotalSizeBytes(): int
    {
        $files = $this->getMediaFiles();
        return (int)array_sum(array_column($files, 'bytes'));
    }

    public function deleteFile(string $file): void
    {
        if ($file !== '') {
            $this->mediaManager->deleteFile($file);
        }
    }

    public function cleanOrphans(): int
    {
        return $this->mediaManager->cleanOrphans();
    }

    public function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }
}
