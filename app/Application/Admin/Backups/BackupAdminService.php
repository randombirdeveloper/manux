<?php

declare(strict_types=1);

namespace App\Application\Admin\Backups;

use App\Application\Contracts\BackupManagerInterface;

final class BackupAdminService
{
    public function __construct(
        private readonly BackupManagerInterface $backupManager
    ) {
    }

    public function listBackups(): array
    {
        return $this->backupManager->listBackups();
    }

    public function createDatabaseBackup(bool $includeUploads): void
    {
        $this->backupManager->createDatabaseBackup($includeUploads);
    }

    public function getScheduleSettings(): array
    {
        return $this->backupManager->getScheduleSettings();
    }

    public function updateScheduleSettings(string $schedule, int $retentionDays, bool $includeUploads): void
    {
        $this->backupManager->updateScheduleSettings($schedule, $retentionDays, $includeUploads);
    }

    public function getBackupPath(string $filename): ?string
    {
        return $this->backupManager->getBackupPath($filename);
    }

    public function deleteBackup(string $filename): void
    {
        $this->backupManager->deleteBackup($filename);
    }
}
