<?php

declare(strict_types=1);

namespace App\Services\Extension;

use ZipArchive;

final class ExtensionZipValidator
{
    private const MAX_COMPRESSED_SIZE = 26214400;
    private const MAX_UNCOMPRESSED_SIZE = 104857600;
    private const MAX_FILE_COUNT = 2000;
    private const MAX_COMPRESSION_RATIO = 100;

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
        $totalCompressedSize = 0;
        $hasManifest = false;

        for ($i = 0; $i < $fileCount; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                $zip->close();
                return ['valid' => false, 'error' => __('errors.invalid_upload_content')];
            }

            $name = (string)$stat['name'];
            $size = (int)$stat['size'];
            $compressedEntrySize = (int)($stat['comp_size'] ?? 0);
            $operatingSystem = 0;
            $externalAttributes = 0;
            $hasExternalAttributes = $zip->getExternalAttributesIndex($i, $operatingSystem, $externalAttributes);

            $totalUncompressedSize += $size;
            if ($totalUncompressedSize > self::MAX_UNCOMPRESSED_SIZE) {
                $zip->close();
                return ['valid' => false, 'error' => __('admin.modules.plugins.error_file_too_large')];
            }

            $totalCompressedSize += $compressedEntrySize;
            if ($size > 0 && $compressedEntrySize === 0) {
                $zip->close();
                return ['valid' => false, 'error' => __('errors.invalid_upload_content')];
            }
            $fileType = ($externalAttributes >> 16) & 0170000;
            if ($hasExternalAttributes && $operatingSystem === ZipArchive::OPSYS_UNIX && $fileType === 0120000) {
                $zip->close();
                return ['valid' => false, 'error' => __('errors.invalid_upload_content')];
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

            if (str_contains(strtolower($name), '/views/') && $extension === 'php') {
                $zip->close();
                return ['valid' => false, 'error' => __('cli.extension_validate_php_view_forbidden', ['id' => $baseName, 'file' => $name])];
            }

            if ($baseName === 'extension.json') {
                $hasManifest = true;
            }
        }

        if ($totalUncompressedSize > 0 && $totalCompressedSize > 0 && ($totalUncompressedSize / $totalCompressedSize) > self::MAX_COMPRESSION_RATIO) {
            $zip->close();
            return ['valid' => false, 'error' => __('admin.modules.plugins.error_file_too_large')];
        }

        $zip->close();

        if (!$hasManifest) {
            return ['valid' => false, 'error' => __('errors.entity_metadata_missing', ['entity' => 'extension.json'])];
        }

        return ['valid' => true];
    }

    public function extractValidatedArchive(string $zipPath, string $targetDir): bool
    {
        $validation = $this->validateZipArchive($zipPath);
        if (!$validation['valid'] || (!is_dir($targetDir) && !mkdir($targetDir, 0755, true))) {
            return false;
        }

        $basePath = realpath($targetDir);
        if ($basePath === false) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            return false;
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            if ($stat === false) {
                $zip->close();
                return false;
            }

            $name = str_replace('\\', '/', (string)$stat['name']);
            $destination = $basePath . DIRECTORY_SEPARATOR . $name;
            $directory = str_ends_with($name, '/') ? $destination : dirname($destination);
            if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
                $zip->close();
                return false;
            }
            if (str_ends_with($name, '/')) {
                continue;
            }

            $stream = $zip->getStream((string)$stat['name']);
            $output = fopen($destination, 'wb');
            if ($stream === false || $output === false) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
                if (is_resource($output)) {
                    fclose($output);
                }
                $zip->close();
                return false;
            }
            $copied = stream_copy_to_stream($stream, $output);
            fclose($stream);
            fclose($output);
            if ($copied === false || $copied !== (int)$stat['size']) {
                $zip->close();
                return false;
            }
        }

        $zip->close();
        return true;
    }
}
