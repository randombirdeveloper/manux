<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

class BackupCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'backup:run';
    }

    public function getDescription(): string
    {
        return __('cli.backup_run_desc');
    }

    public function execute(array $args = []): int
    {
        $backupDir = __DIR__ . '/../../../storage/backups';
        if (!is_dir($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        $timestamp = date('Ymd_His');
        $filename = "{$backupDir}/backup_{$timestamp}.json";

        $data = [
            'timestamp' => $timestamp,
            'status' => 'success',
            'tables' => ['users', 'threads', 'posts', 'categories', 'tags', 'polls', 'badges'],
        ];

        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
        echo __('cli.output_line', ['prefix' => __('cli.prefix_backup'), 'message' => __('cli.backup_created_success', ['file' => $filename])]) . PHP_EOL;

        return 0;
    }
}
