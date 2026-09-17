<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\BackupManagerInterface;
use App\Database\Connection;
use App\Settings\SettingsSchemaManager;
use PDO;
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
        $sqlPath = $this->createBackup();
        $baseName = basename($sqlPath);
        $size = filesize($sqlPath);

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
        $timestamp = date('Y_m_d_His');
        $fileName = "backup_{$timestamp}.sql";
        $filePath = "{$this->backupDir}/{$fileName}";

        $backupService = new \App\Database\Backup\DatabaseBackupService($this->connection);
        $backupService->exportSql($filePath);

        if (class_exists(ZipArchive::class)) {
            $zipName = "backup_{$timestamp}.zip";
            $zipPath = "{$this->backupDir}/{$zipName}";
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFile($filePath, $fileName);
                $zip->close();
                @unlink($filePath);
                return $zipPath;
            }
        }

        return $filePath;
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
                $size = filesize($file);
                $mtime = filemtime($file);
                $list[] = [
                    'filename' => $base,
                    'size' => $size,
                    'size_formatted' => round($size / 1024, 2) . ' KB',
                    'created_at' => date('Y-m-d H:i:s', is_int($mtime) ? $mtime : time()),
                ];
            }
        }

        usort($list, function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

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
}
