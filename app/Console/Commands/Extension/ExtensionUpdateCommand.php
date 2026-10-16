<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Services\Extension\ExtensionPackageInstaller;

final class ExtensionUpdateCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:update';
    }

    public function getDescription(): string
    {
        return 'Update an existing extension from an updated ZIP package';
    }

    public function execute(array $args): int
    {
        $targetId = null;
        $zipPath = null;

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg === '' || str_starts_with($arg, '-')) {
                continue;
            }
            if ($targetId === null) {
                $targetId = $arg;
            } elseif ($zipPath === null) {
                $zipPath = $arg;
            }
        }

        if ($targetId === null || $zipPath === null) {
            $out = 'Error: Extension ID and package path are required. Usage: php console extension:update <id> <package.zip>' . PHP_EOL;
            echo $out;
            return 1;
        }

        if (!file_exists($zipPath)) {
            echo sprintf('Error: Package file [%s] not found.%s', $zipPath, PHP_EOL);
            return 1;
        }

        $installer = new ExtensionPackageInstaller();
        try {
            $result = $installer->installFromZip($zipPath, $targetId);
            echo sprintf('Extension [%s] updated successfully to v%s%s', $result['id'], $result['version'], PHP_EOL);
            if (!empty($result['backup_path'])) {
                echo sprintf('Backup saved to: %s%s', $result['backup_path'], PHP_EOL);
            }
            return 0;
        } catch (\Throwable $e) {
            echo sprintf('Error updating extension: %s%s', $e->getMessage(), PHP_EOL);
            return 1;
        }
    }
}
