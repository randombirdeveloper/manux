<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\BackupManagerInterface;
use App\Database\Connection;
use App\Settings\SettingsSchemaManager;
use ZipArchive;

final class BackupManager implements BackupManagerInterface
{
    private string $backupDir;
    private Connection $connection;
    private SettingsSchemaManager $settings;

    public function __construct(
        ?string $backupDir = null,
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null
    ) {
        $this->backupDir = $backupDir ?? \App\Core\Path::storage('backups');
        if (!is_dir($this->backupDir)) {
            @mkdir($this->backupDir, 0775, true);
        }
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->settings = $settings ?? new SettingsSchemaManager();
    }

    public function createDatabaseBackup(bool $includeUploads = false): array
    {
        $timestamp = date('Y_m_d_His');
        $sqlName = "database_{$timestamp}.sql";
        $sqlPath = "{$this->backupDir}/{$sqlName}";

        $backupService = new \App\Database\Backup\DatabaseBackupService($this->connection);
        $backupService->exportSql($sqlPath);

        $finalPath = $sqlPath;
        if (class_exists(ZipArchive::class)) {
            $zipName = "backup_{$timestamp}.zip";
            $zipPath = "{$this->backupDir}/{$zipName}";
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFile($sqlPath, 'database.sql');

                if ($includeUploads) {
                    $this->addDirectoryToZip($zip, \App\Core\Path::storage('uploads'), 'uploads');
                    $this->addDirectoryToZip($zip, \App\Core\Path::storage('attachments'), 'attachments');
                }

                $zip->close();
                @unlink($sqlPath);
                $finalPath = $zipPath;
            }
        }

        $baseName = basename($finalPath);
        $size = filesize($finalPath) ?: 0;

        return [
            'file' => $baseName,
            'filename' => $baseName,
            'size' => round($size / 1024, 2) . ' KB',
            'size_bytes' => $size,
            'size_formatted' => round($size / 1024, 2) . ' KB',
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    public function createBackup(): string
    {
        $res = $this->createDatabaseBackup(false);
        return $this->getBackupPath($res['filename']) ?? '';
    }

    public function listBackups(): array
    {
        $files = glob("{$this->backupDir}/*.*");
        if (!$files) {
            return [];
        }

        $list = [];
        foreach ($files as $file) {
            if (is_file($file)) {
                $base = basename($file);
                $size = filesize($file) ?: 0;
                $mtime = filemtime($file);
                $list[] = [
                    'filename' => $base,
                    'size' => $size,
                    'size_formatted' => round($size / 1024, 2) . ' KB',
                    'created_at' => date('Y-m-d H:i:s', is_int($mtime) ? $mtime : time()),
                ];
            }
        }

        usort($list, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return $list;
    }

    public function getBackupPath(string $filename): ?string
    {
        $sanitized = basename($filename);
        $fullPath = "{$this->backupDir}/{$sanitized}";
        return file_exists($fullPath) ? $fullPath : null;
    }

    public function deleteBackup(string $filename): bool
    {
        $path = $this->getBackupPath($filename);
        if ($path !== null && file_exists($path)) {
            return unlink($path);
        }
        return false;
    }

    public function verifySnapshot(string $filename): array
    {
        $path = $this->getBackupPath($filename);
        if ($path === null) {
            return ['valid' => false, 'error' => 'File not found'];
        }

        if (str_ends_with($filename, '.zip') && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            $res = $zip->open($path, ZipArchive::CHECKCONS);
            if ($res !== true) {
                return ['valid' => false, 'error' => 'Corrupt or unreadable ZIP archive'];
            }
            $numFiles = $zip->numFiles;
            $hasDb = $zip->locateName('database.sql') !== false;
            $zip->close();
            return [
                'valid' => $hasDb,
                'file_count' => $numFiles,
                'has_database' => $hasDb,
                'error' => $hasDb ? null : 'database.sql missing from archive',
            ];
        }

        $size = filesize($path) ?: 0;
        return [
            'valid' => $size > 0,
            'size_bytes' => $size,
            'error' => $size > 0 ? null : 'Empty backup file',
        ];
    }

    public function getScheduleSettings(): array
    {
        return [
            'schedule' => (string)$this->settings->getSetting('backup_auto_schedule', 'off'),
            'retention_days' => max(1, (int)$this->settings->getSetting('backup_retention_days', 30)),
            'include_uploads' => (bool)$this->settings->getSetting('backup_auto_include_uploads', false),
            'last_run_at' => $this->settings->getSetting('backup_last_auto_run_at', null),
        ];
    }

    public function updateScheduleSettings(string $schedule, int $retentionDays = 30, bool $includeUploads = false): void
    {
        $allowed = ['off', 'daily', 'weekly'];
        $schedule = in_array($schedule, $allowed, true) ? $schedule : 'off';

        $this->settings->setSetting('backup_auto_schedule', $schedule);
        $this->settings->setSetting('backup_retention_days', max(1, $retentionDays));
        $this->settings->setSetting('backup_auto_include_uploads', $includeUploads);
    }

    public function pruneOldBackups(int $retentionDays = 30): int
    {
        $files = $this->listBackups();
        $cutoff = time() - ($retentionDays * 86400);
        $prunedCount = 0;

        foreach ($files as $file) {
            $createdTs = strtotime($file['created_at']);
            if ($createdTs > 0 && ($retentionDays <= 0 || $createdTs <= $cutoff)) {
                if ($this->deleteBackup($file['filename'])) {
                    $prunedCount++;
                }
            }
        }

        return $prunedCount;
    }

    public function runScheduledBackupIfNeeded(): ?array
    {
        $settings = $this->getScheduleSettings();
        $schedule = $settings['schedule'];

        if ($schedule === 'off') {
            return null;
        }

        $lastRun = $settings['last_run_at'] ? strtotime((string)$settings['last_run_at']) : 0;
        $now = time();
        $requiredInterval = $schedule === 'weekly' ? 7 * 86400 : 86400;

        if (($now - $lastRun) < $requiredInterval) {
            return null;
        }

        $backupResult = $this->createDatabaseBackup((bool)$settings['include_uploads']);
        $this->settings->setSetting('backup_last_auto_run_at', date('Y-m-d H:i:s'));
        $this->pruneOldBackups((int)$settings['retention_days']);

        return $backupResult;
    }

    private function addDirectoryToZip(ZipArchive $zip, string $dirPath, string $zipPath): void
    {
        if (!is_dir($dirPath)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dirPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($dirPath) + 1);
            if ($file->isDir()) {
                $zip->addEmptyDir("{$zipPath}/{$relativePath}");
            } elseif ($file->isFile()) {
                $zip->addFile($filePath, "{$zipPath}/{$relativePath}");
            }
        }
    }
}
