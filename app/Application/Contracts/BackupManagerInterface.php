<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface BackupManagerInterface
{
    public function createDatabaseBackup(bool $includeUploads = false): array;

    public function listBackups(): array;

    public function getBackupPath(string $filename): ?string;

    public function deleteBackup(string $filename): bool;

    public function getScheduleSettings(): array;

    public function updateScheduleSettings(string $schedule, int $retentionDays = 30, bool $includeUploads = false): void;

    public function pruneOldBackups(int $retentionDays = 30): int;

    public function runScheduledBackupIfNeeded(): ?array;

    public function verifySnapshot(string $filename): array;
}
