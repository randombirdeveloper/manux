<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Source;

use App\Core\Path;
use RuntimeException;
use ZipArchive;

final class ArchiveExtractor
{
    private const int MAX_TOTAL_UNCOMPRESSED_BYTES = 1073741824;
    private const int MAX_FILES_COUNT = 50000;
    private const int MAX_SINGLE_FILE_BYTES = 104857600;

    private string $scratchDir;

    public function __construct(?string $scratchDir = null)
    {
        $this->scratchDir = $scratchDir ?? Path::storage('scratch');
        if (!is_dir($this->scratchDir)) {
            @mkdir($this->scratchDir, 0775, true);
        }
    }

    public function extractArchive(string $archiveFilePath, string $runUuid): string
    {
        if (!file_exists($archiveFilePath)) {
            throw new RuntimeException(__('errors.general'));
        }

        $targetDir = "{$this->scratchDir}/extracted_{$runUuid}";
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $realTargetDir = realpath($targetDir);
        if ($realTargetDir === false) {
            throw new RuntimeException(__('errors.general'));
        }

        if (str_ends_with(strtolower($archiveFilePath), '.zip')) {
            $this->extractZip($archiveFilePath, $realTargetDir);
        } elseif (str_ends_with(strtolower($archiveFilePath), '.tar.gz') || str_ends_with(strtolower($archiveFilePath), '.tgz')) {
            $this->extractTarGz($archiveFilePath, $realTargetDir);
        } else {
            throw new RuntimeException(__('errors.general'));
        }

        return $realTargetDir;
    }

    public function cleanup(string $runUuid): void
    {
        $targetDir = "{$this->scratchDir}/extracted_{$runUuid}";
        if (is_dir($targetDir)) {
            $this->recursiveRmdir($targetDir);
        }
    }

    private function extractZip(string $zipPath, string $targetDir): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException(__('errors.general'));
        }

        $zip = new ZipArchive();
        $res = $zip->open($zipPath);
        if ($res !== true) {
            throw new RuntimeException(__('errors.general'));
        }

        $totalBytes = 0;
        $numFiles = $zip->numFiles;

        if ($numFiles > self::MAX_FILES_COUNT) {
            $zip->close();
            throw new RuntimeException(__('errors.general'));
        }

        for ($i = 0; $i < $numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $entryName = (string)$stat['name'];
            $entrySize = (int)$stat['size'];

            $this->assertSafePath($entryName);

            if ($entrySize > self::MAX_SINGLE_FILE_BYTES) {
                $zip->close();
                throw new RuntimeException(__('errors.general'));
            }

            $totalBytes += $entrySize;
            if ($totalBytes > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                $zip->close();
                throw new RuntimeException(__('errors.general'));
            }
        }

        for ($i = 0; $i < $numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }

            $entryName = (string)$stat['name'];
            $destPath = $targetDir . '/' . ltrim($entryName, '/');

            if (str_ends_with($entryName, '/')) {
                if (!is_dir($destPath)) {
                    @mkdir($destPath, 0775, true);
                }
                continue;
            }

            $destDir = dirname($destPath);
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0775, true);
            }

            $fpIn = $zip->getStream($entryName);
            if (!$fpIn) {
                continue;
            }

            $fpOut = fopen($destPath, 'wb');
            if ($fpOut) {
                stream_copy_to_stream($fpIn, $fpOut);
                fclose($fpOut);
            }
            fclose($fpIn);
        }

        $zip->close();
    }

    private function extractTarGz(string $tarPath, string $targetDir): void
    {
        $archive = new \PharData($tarPath);
        $totalBytes = 0;
        $filesCount = 0;
        $iterator = new \RecursiveIteratorIterator($archive, \RecursiveIteratorIterator::LEAVES_ONLY);

        foreach ($iterator as $file) {
            if (!$file instanceof \PharFileInfo) {
                continue;
            }

            $relativePath = $iterator->getSubPathName();
            $this->assertSafePath($relativePath);
            if ($file->isLink() || ++$filesCount > self::MAX_FILES_COUNT || $file->getSize() > self::MAX_SINGLE_FILE_BYTES) {
                throw new RuntimeException(__('errors.general'));
            }

            $totalBytes += $file->getSize();
            if ($totalBytes > self::MAX_TOTAL_UNCOMPRESSED_BYTES) {
                throw new RuntimeException(__('errors.general'));
            }

            $destination = $targetDir . '/' . $relativePath;
            if ($file->isDir()) {
                @mkdir($destination, 0775, true);
                continue;
            }
            $destinationDir = dirname($destination);
            if (!is_dir($destinationDir)) {
                @mkdir($destinationDir, 0775, true);
            }
            if (!copy($file->getPathname(), $destination)) {
                throw new RuntimeException(__('errors.general'));
            }
        }
    }

    private function assertSafePath(string $path): void
    {
        $normalized = str_replace('\\', '/', $path);
        if (str_starts_with($normalized, '/') || str_starts_with($normalized, '..') || str_contains($normalized, '/../')) {
            throw new RuntimeException(__('errors.general'));
        }
    }

    private function recursiveRmdir(string $dir): void
    {
        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = "{$dir}/{$file}";
            if (is_dir($path) && !is_link($path)) {
                $this->recursiveRmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
