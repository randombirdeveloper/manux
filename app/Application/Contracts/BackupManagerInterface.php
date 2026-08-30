<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface BackupManagerInterface
{
    public function createDatabaseBackup(bool $includeUploads = false): array;

    public function listBackups(): array;

    public function getBackupPath(string $filename): ?string;

    public function deleteBackup(string $filename): bool;
}
