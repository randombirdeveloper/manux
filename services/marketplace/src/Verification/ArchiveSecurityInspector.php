<?php

declare(strict_types=1);

namespace Marketplace\Verification;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

final class ArchiveSecurityInspector
{
    private const MAX_UNCOMPRESSED_SIZE_BYTES = 52428800;
    private const MAX_COMPRESSION_RATIO = 100;
    private const FORBIDDEN_EXTENSIONS = ['exe', 'bat', 'sh', 'bin', 'dll', 'so', 'dylib', 'cmd', 'vbs', 'ps1'];

    public function inspectAndExtract(string $zipPath, string $targetDir): array
    {
        if (!file_exists($zipPath) || filesize($zipPath) === 0) {
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'EMPTY_OR_MISSING_ARCHIVE',
                'details' => ['error_key' => 'EMPTY_OR_MISSING_ARCHIVE'],
            ];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'INVALID_ZIP_ARCHIVE',
                'details' => ['error_key' => 'INVALID_ZIP_ARCHIVE'],
            ];
        }

        $totalUncompressed = 0;
        $compressedSize = max(1, filesize($zipPath));

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $name = str_replace('\\', '/', (string)$stat['name']);
            $operatingSystem = 0;
            $externalAttributes = 0;
            $hasExternalAttributes = $zip->getExternalAttributesIndex($i, $operatingSystem, $externalAttributes);
            if (str_contains($name, '../') || str_starts_with($name, '/') || str_starts_with($name, '..')) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'PATH_TRAVERSAL_DETECTED',
                    'details' => ['file' => $name],
                ];
            }

            $fileType = ($externalAttributes >> 16) & 0170000;
            if ($hasExternalAttributes && $operatingSystem === ZipArchive::OPSYS_UNIX && $fileType === 0120000) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'SYMBOLIC_LINK_DETECTED',
                    'details' => ['file' => $name],
                ];
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, self::FORBIDDEN_EXTENSIONS, true)) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'FORBIDDEN_EXECUTABLE_DETECTED',
                    'details' => ['file' => $name, 'extension' => $ext],
                ];
            }

            $totalUncompressed += (int)$stat['size'];
            if ($totalUncompressed > self::MAX_UNCOMPRESSED_SIZE_BYTES) {
                $zip->close();
                return [
                    'name' => 'archive_security',
                    'status' => 'failed',
                    'error_code' => 'ZIP_SIZE_LIMIT_EXCEEDED',
                    'details' => ['total_size' => $totalUncompressed],
                ];
            }
        }

        if (($totalUncompressed / $compressedSize) > self::MAX_COMPRESSION_RATIO) {
            $zip->close();
            return [
                'name' => 'archive_security',
                'status' => 'failed',
                'error_code' => 'ZIP_BOMB_RATIO_EXCEEDED',
                'details' => ['ratio' => $totalUncompressed / $compressedSize],
            ];
        }

        $zip->extractTo($targetDir);
        $numFiles = $zip->numFiles;
        $zip->close();

        return [
            'name' => 'archive_security',
            'status' => 'passed',
            'error_code' => null,
            'details' => ['total_files' => $numFiles, 'uncompressed_bytes' => $totalUncompressed],
        ];
    }

    public function recursiveDelete(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if ($item->isDir() && !$item->isLink()) {
                rmdir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
