<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;

final class ReleaseBuildCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'release:build';
    }

    public function getDescription(): string
    {
        return __('cli.backup_run_desc');
    }

    public function execute(array $args): int
    {
        $script = \App\Core\Path::base('scripts/build-release.php');
        if (!file_exists($script)) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_error'), 'message' => __('errors.not_found')]) . PHP_EOL;
            return 1;
        }

        try {
            \App\Core\FileLoader::load($script);
            return 0;
        } catch (\Throwable $e) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_error'), 'message' => $e->getMessage()]) . PHP_EOL;
            return 1;
        }
    }
}
