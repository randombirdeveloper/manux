<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Services\Extension\ExtensionPackageInstaller;

final class ExtensionInstallCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:install';
    }

    public function getDescription(): string
    {
        return 'Install an extension or theme from a validated ZIP package';
    }

    public function execute(array $args): int
    {
        $zipPath = null;
        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if ($arg !== '' && !str_starts_with($arg, '-')) {
                $zipPath = $arg;
                break;
            }
        }

        if ($zipPath === null) {
            $out = 'Error: Package ZIP path is required. Usage: php console extension:install <path.zip>' . PHP_EOL;
            echo $out;
            return 1;
        }

        if (!file_exists($zipPath)) {
            echo sprintf('Error: Package file [%s] not found.%s', $zipPath, PHP_EOL);
            return 1;
        }

        $installer = new ExtensionPackageInstaller();
        try {
            $result = $installer->installFromZip($zipPath);
            echo sprintf('Extension [%s] v%s installed successfully to %s%s', $result['id'], $result['version'], $result['target_dir'], PHP_EOL);
            return 0;
        } catch (\Throwable $e) {
            echo sprintf('Error installing package: %s%s', $e->getMessage(), PHP_EOL);
            return 1;
        }
    }
}
