<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Admin\Categories\CategoryImageUploaderInterface;
use Psr\Http\Message\UploadedFileInterface;

final class LocalCategoryImageUploader implements CategoryImageUploaderInterface
{
    private const MAXIMUM_FILE_SIZE = 5242880;

    private const ALLOWED_MIME_TYPES = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
    ];

    public function upload(UploadedFileInterface $file): ?string
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return null;
        }

        $extension = strtolower(pathinfo((string)$file->getClientFilename(), PATHINFO_EXTENSION));
        $size = $file->getSize() ?? 0;
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer((string)$file->getStream());

        if (!$this->isAllowed($extension, $mimeType, $size)) {
            return null;
        }

        $uploadDirectory = $this->rootDirectory() . '/public/uploads/categories';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
            return null;
        }

        $filename = 'cat_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $file->moveTo($uploadDirectory . '/' . $filename);

        return '/uploads/categories/' . $filename;
    }

    private function isAllowed(string $extension, string|false $mimeType, int $size): bool
    {
        return isset(self::ALLOWED_MIME_TYPES[$extension])
            && is_string($mimeType)
            && in_array($mimeType, self::ALLOWED_MIME_TYPES[$extension], true)
            && $size > 0
            && $size <= self::MAXIMUM_FILE_SIZE;
    }

    private function rootDirectory(): string
    {
        return defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 3);
    }
}
