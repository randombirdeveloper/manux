<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Storage;

use App\Plugins\BlogPlugin\Domain\Entities\BlogMedia;
use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;
use InvalidArgumentException;
use RuntimeException;

class BlogMediaStorage
{
    private string $storageDir;
    private array $allowedMimeExtensions = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'application/pdf' => ['pdf'],
        'text/plain' => ['txt'],
        'application/zip' => ['zip'],
    ];

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? \App\Core\Path::storage('app/blog');
        if (!is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0755, true);
        }
    }

    public function storeUpload(
        array $file,
        int $authorId,
        string $tenantId = 'default',
        BlogMediaRole $role = BlogMediaRole::INLINE
    ): BlogMedia {
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('blog.media.invalid_upload');
        }

        $tmpPath = $file['tmp_name'];
        $originalName = \App\Security\PathSanitizer::sanitizeFilename((string)($file['name'] ?? 'upload.bin'));
        $fileSize = (int)($file['size'] ?? filesize($tmpPath));

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = ($finfo !== false ? finfo_file($finfo, $tmpPath) : null) ?: 'application/octet-stream';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!isset($this->allowedMimeExtensions[$mimeType])) {
            throw new InvalidArgumentException('blog.media.unsupported_type');
        }

        $requestedExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExts = $this->allowedMimeExtensions[$mimeType];
        $extension = in_array($requestedExt, $allowedExts, true) ? $requestedExt : $allowedExts[0];

        $rawContent = (string)@file_get_contents($tmpPath);
        \App\Security\FileUploadSanitizer::inspectBinaryContent($rawContent, $extension);

        $checksum = hash_file('sha256', $tmpPath);
        if ($checksum === false) {
            throw new RuntimeException('blog.media.checksum_failed');
        }

        $safeName = $checksum . '.' . $extension;
        $relativeDir = date('Y/m');
        $targetDir = $this->storageDir . '/' . $relativeDir;

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $targetPath = $targetDir . '/' . $safeName;
        $relativePath = $relativeDir . '/' . $safeName;

        if (!file_exists($targetPath)) {
            if (!move_uploaded_file($tmpPath, $targetPath) && !copy($tmpPath, $targetPath)) {
                throw new RuntimeException('blog.media.save_failed');
            }
        }

        return new BlogMedia(
            null,
            $tenantId,
            $authorId,
            $originalName,
            $relativePath,
            $fileSize,
            $mimeType,
            $role,
            $checksum,
            date('Y-m-d H:i:s')
        );
    }

    public function getAbsolutePath(string $relativePath): string
    {
        return $this->storageDir . '/' . ltrim($relativePath, '/');
    }

    public function exists(string $relativePath): bool
    {
        return file_exists($this->getAbsolutePath($relativePath));
    }

    public function delete(string $relativePath): bool
    {
        $path = $this->getAbsolutePath($relativePath);
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }
}
