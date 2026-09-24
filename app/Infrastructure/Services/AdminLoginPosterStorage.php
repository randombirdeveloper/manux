<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Core\Path;
use InvalidArgumentException;
use RuntimeException;

class AdminLoginPosterStorage
{
    public const int MAX_FILE_SIZE = 5242880;
    public const array ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private string $seedDir;
    private string $uploadDir;
    private string $maintenanceSeedDir;

    public function __construct(
        ?string $seedDir = null,
        ?string $uploadDir = null,
        ?string $maintenanceSeedDir = null
    ) {
        $this->seedDir = $seedDir ?? Path::public('assets/admin_login/posters/seeds');
        $this->uploadDir = $uploadDir ?? Path::public('uploads/admin_login/posters');
        $this->maintenanceSeedDir = $maintenanceSeedDir ?? Path::public('assets/maintenance/posters');
    }

    public function seedDefaultPosters(): array
    {
        if (!is_dir($this->seedDir)) {
            mkdir($this->seedDir, 0755, true);
        }

        if (is_dir($this->maintenanceSeedDir)) {
            $files = glob($this->maintenanceSeedDir . '/*.webp');
            if ($files !== false) {
                foreach ($files as $file) {
                    $dest = $this->seedDir . '/' . basename($file);
                    if (!file_exists($dest)) {
                        copy($file, $dest);
                    }
                }
            }
        }

        return $this->getSeedPosters();
    }

    public function getSeedPosters(): array
    {
        $files = $this->scanImageFiles($this->seedDir);
        if (empty($files)) {
            return [];
        }

        $posters = [];
        foreach ($files as $file) {
            $posters[] = '/assets/admin_login/posters/seeds/' . basename($file);
        }
        sort($posters, SORT_NATURAL);
        return $posters;
    }

    public function getUserPosters(): array
    {
        $files = $this->scanImageFiles($this->uploadDir);
        if (empty($files)) {
            return [];
        }

        $posters = [];
        foreach ($files as $file) {
            $posters[] = '/uploads/admin_login/posters/' . basename($file);
        }
        sort($posters, SORT_NATURAL);
        return $posters;
    }

    private function scanImageFiles(string $dir): array
    {
        if (!is_dir($dir)) {
            return [];
        }

        $items = scandir($dir);
        if ($items === false) {
            return [];
        }

        $files = [];
        $validExts = ['webp', 'jpg', 'jpeg', 'png'];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $ext = strtolower(pathinfo($item, PATHINFO_EXTENSION));
            if (in_array($ext, $validExts, true) && is_file($dir . '/' . $item)) {
                $files[] = $dir . '/' . $item;
            }
        }

        return $files;
    }

    public function getAllPostersDetailed(): array
    {
        $detailed = [];

        foreach ($this->getSeedPosters() as $url) {
            $filename = basename($url);
            $detailed[$url] = [
                'id' => $url,
                'url' => $url,
                'filename' => $filename,
                'type' => 'seed',
                'is_deletable' => false,
                'exists' => is_file($this->seedDir . '/' . $filename),
            ];
        }

        foreach ($this->getUserPosters() as $url) {
            $filename = basename($url);
            $detailed[$url] = [
                'id' => $url,
                'url' => $url,
                'filename' => $filename,
                'type' => 'user',
                'is_deletable' => true,
                'exists' => is_file($this->uploadDir . '/' . $filename),
            ];
        }

        return $detailed;
    }

    public function uploadPoster(string $tempFilePath, string $originalName = ''): array
    {
        if (!is_file($tempFilePath) || !is_readable($tempFilePath)) {
            throw new InvalidArgumentException((string)__('admin.login_appearance.invalid_file'));
        }

        if (filesize($tempFilePath) > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException((string)__('admin.login_appearance.file_too_large'));
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string)finfo_file($finfo, $tempFilePath) : '';

        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException((string)__('admin.login_appearance.invalid_file'));
        }

        $imageInfo = @getimagesize($tempFilePath);
        if ($imageInfo === false) {
            throw new InvalidArgumentException((string)__('admin.login_appearance.invalid_file'));
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }

        $extension = self::ALLOWED_MIMES[$mime];
        $filename = 'login_poster_' . bin2hex(random_bytes(8)) . '.' . $extension;
        $targetPath = $this->uploadDir . '/' . $filename;

        if (!copy($tempFilePath, $targetPath)) {
            throw new RuntimeException((string)__('errors.internal_error'));
        }

        $url = '/uploads/admin_login/posters/' . $filename;

        return [
            'id' => $url,
            'url' => $url,
            'filename' => $filename,
            'type' => 'user',
            'is_deletable' => true,
        ];
    }

    public function saveUploadedPoster(mixed $file): string
    {
        if (is_string($file)) {
            $res = $this->uploadPoster($file);
            return $res['url'];
        }

        if (is_array($file) && isset($file['tmp_name'])) {
            $tmp = (string)$file['tmp_name'];
            $name = (string)($file['name'] ?? '');
            $res = $this->uploadPoster($tmp, $name);
            return $res['url'];
        }

        if (is_object($file) && method_exists($file, 'getStream')) {
            $tmpPath = tempnam(sys_get_temp_dir(), 'poster_');
            if ($tmpPath === false) {
                throw new RuntimeException((string)__('errors.internal_error'));
            }
            if (method_exists($file, 'moveTo')) {
                $file->moveTo($tmpPath);
            } else {
                file_put_contents($tmpPath, (string)$file->getStream());
            }
            try {
                $orig = method_exists($file, 'getClientFilename') ? (string)$file->getClientFilename() : '';
                $res = $this->uploadPoster($tmpPath, $orig);
                return $res['url'];
            } finally {
                if (is_file($tmpPath)) {
                    @unlink($tmpPath);
                }
            }
        }

        throw new InvalidArgumentException((string)__('admin.login_appearance.invalid_file'));
    }

    public function deleteUserPoster(string $posterIdOrFilename): bool
    {
        $clean = basename($posterIdOrFilename);
        $targetPath = $this->uploadDir . '/' . $clean;

        if (is_file($targetPath)) {
            @unlink($targetPath);
            return true;
        }

        return false;
    }

    public function validatePosterFileExists(string $posterUrl): bool
    {
        $clean = basename($posterUrl);
        if (str_starts_with($posterUrl, '/assets/admin_login/posters/seeds/')) {
            return is_file($this->seedDir . '/' . $clean);
        }
        if (str_starts_with($posterUrl, '/uploads/admin_login/posters/')) {
            return is_file($this->uploadDir . '/' . $clean);
        }
        return false;
    }
}
