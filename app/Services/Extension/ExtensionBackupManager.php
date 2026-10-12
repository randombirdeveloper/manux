<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Core\Path;
use ZipArchive;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use RuntimeException;

final class ExtensionBackupManager
{
    public function __construct(
        private readonly string $backupsDir = '',
        private readonly ?ExtensionZipValidator $zipValidator = null
    ) {
    }

    public function createBackup(string $extensionId, string $targetDir): string
    {
        $backupsBase = $this->resolveBackupsDir();
        if (!is_dir($backupsBase)) {
            mkdir($backupsBase, 0755, true);
        }

        $backupFile = $backupsBase . '/' . $extensionId . '_backup_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not initialize backup zip archive');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($targetDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($targetDir) + 1);
                $zip->addFile($filePath, str_replace('\\', '/', $relativePath));
            }
        }

        $zip->close();
        return $backupFile;
    }

    public function verifyBackup(string $backupPath): bool
    {
        if (!file_exists($backupPath) || filesize($backupPath) === 0) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($backupPath) !== true) {
            return false;
        }

        $hasManifest = $zip->locateName('extension.json') !== false;
        $numFiles = $zip->numFiles;
        $zip->close();

        return $hasManifest && $numFiles > 0;
    }

    public function restoreBackup(string $backupPath, string $targetDir): void
    {
        if (!file_exists($backupPath)) {
            return;
        }

        $validator = $this->zipValidator ?? new ExtensionZipValidator();
        if (!$validator->validateZipArchive($backupPath)['valid']) {
            return;
        }

        if (is_dir($targetDir)) {
            $this->recursiveDelete($targetDir);
        }
        $validator->extractValidatedArchive($backupPath, $targetDir);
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
            if ($item->isDir()) {
                rmdir($item->getRealPath());
            } else {
                unlink($item->getRealPath());
            }
        }
        rmdir($dir);
    }

    private function resolveBackupsDir(): string
    {
        if ($this->backupsDir !== '') {
            return $this->backupsDir;
        }
        return Path::storage('backups');
    }
}
