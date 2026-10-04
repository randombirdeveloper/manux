<?php

declare(strict_types=1);

namespace App\Services\Extension;

use ZipArchive;

final class ExtensionZipValidator
{
    private const MAX_COMPRESSED_SIZE = 26214400;
    private const MAX_UNCOMPRESSED_SIZE = 104857600;
    private const MAX_FILE_COUNT = 2000;

    private const BLOCKED_EXTENSIONS = [
        'phar', 'exe', 'sh', 'bash', 'bin', 'cgi', 'pl', 'py', 'so', 'dll', 'bat', 'cmd', 'vbs',
    ];

    private const BLOCKED_FILENAMES = [
        '.htaccess', 'web.config', 'nginx.conf', '.env', '.env.example', '.env.local',
    ];

    public function validateZipArchive(string $zipPath): array
    {
        if (!is_file($zipPath)) {
            return ['valid' => false, 'error' => __('errors.not_found')];
        }

        $compressedSize = filesize($zipPath);
        if ($compressedSize === false || $compressedSize > self::MAX_COMPRESSED_SIZE) {
            return ['valid' => false, 'error' => __('admin.modules.plugins.error_file_too_large')];
        }

        $zip = new ZipArchive();
        $openResult = $zip->open($zipPath, ZipArchive::RDONLY);
        if ($openResult !== true) {
            return ['valid' => false, 'error' => __('errors.invalid_upload_content')];
        }

        $fileCount = $zip->numFiles;
        if ($fileCount > self::MAX_FILE_COUNT) {
            $zip->close();
            return ['valid' => false, 'error' => __('admin.modules.plugins.error_file_too_large')];
        }

        $totalUncompressedSize = 0;
        $hasManifest = false;

        for ($i = 0; $i < $fileCount; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                $zip->close();
                return ['valid' => false, 'error' => __('errors.invalid_upload_content')];
            }

            $name = (string)$stat['name'];
            $size = (int)$stat['size'];

            $totalUncompressedSize += $size;
            if ($totalUncompressedSize > self::MAX_UNCOMPRESSED_SIZE) {
                $zip->close();
                return ['valid' => false, 'error' => __('admin.modules.plugins.error_file_too_large')];
            }

            if (str_contains($name, '../') || str_contains($name, '..\\') || str_starts_with($name, '/') || str_starts_with($name, '\\')) {
                $zip->close();
                return ['valid' => false, 'error' => __('errors.storage_path_invalid')];
            }

            $baseName = basename($name);
            $lowerBase = strtolower($baseName);

            if (in_array($lowerBase, self::BLOCKED_FILENAMES, true)) {
                $zip->close();
                return ['valid' => false, 'error' => __('admin.modules.plugins.error_dangerous_extension')];
            }

            $extension = strtolower(pathinfo($baseName, PATHINFO_EXTENSION));
            if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
                $zip->close();
                return ['valid' => false, 'error' => __('admin.modules.plugins.error_dangerous_extension')];
            }

            if ($baseName === 'extension.json') {
                $hasManifest = true;
            }
        }

        $zip->close();

        if (!$hasManifest) {
            return ['valid' => false, 'error' => __('errors.entity_metadata_missing', ['entity' => 'extension.json'])];
        }

        return ['valid' => true];
    }
}
