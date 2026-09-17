<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\ConfigLoader;
use App\Core\Container;
use App\Core\Path;
use App\Core\Routing\RouteCatalog;
use App\I18n\Translator;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class DevWatchCommand implements CommandInterface
{
    public function __construct(
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'dev:watch';
    }

    public function getDescription(): string
    {
        return $this->trans('cli.dev_watch_desc');
    }

    public function execute(array $args): int
    {
        $isOnce = in_array('--once', $args, true);
        $maxIterations = $isOnce ? 1 : PHP_INT_MAX;
        $pollMs = 500;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '--iterations=')) {
                $maxIterations = max(1, (int)substr($arg, 13));
            } elseif (str_starts_with($arg, '--poll-ms=')) {
                $pollMs = max(50, (int)substr($arg, 10));
            }
        }

        $watchPaths = [
            Path::app(),
            Path::config(),
            Path::routes(),
        ];

        $tracked = $this->scanFileTimestamps($watchPaths);

        if ($isOnce) {
            $prefix = $this->trans('cli.prefix_info');
            $msg = $this->trans('cli.dev_watch_single_run', ['count' => (string)count($tracked)]);
            echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;
            return 0;
        }

        $prefix = $this->trans('cli.prefix_info');
        $msg = $this->trans('cli.dev_watch_started');
        echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;

        $iterations = 0;
        while ($iterations < $maxIterations) {
            usleep($pollMs * 1000);
            $iterations++;

            $current = $this->scanFileTimestamps($watchPaths);
            $changedFile = null;

            foreach ($current as $file => $mtime) {
                $fileStr = (string)$file;
                if (!isset($tracked[$fileStr]) || $mtime > $tracked[$fileStr]) {
                    $changedFile = $fileStr;
                    break;
                }
            }

            if ($changedFile !== null) {
                RouteCatalog::clearCache();
                ConfigLoader::clearCache();
                Container::clearCache();

                $prefix = $this->trans('cli.prefix_ok');
                $msg = $this->trans('cli.dev_watch_reloaded', ['file' => basename($changedFile)]);
                echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;

                $tracked = $current;
            }
        }

        return 0;
    }

    private function trans(string $key, array $params = []): string
    {
        return $this->translator?->trans($key, $params) ?? __($key, $params);
    }

    private function scanFileTimestamps(array $paths): array
    {
        $timestamps = [];
        foreach ($paths as $path) {
            if (!is_dir($path)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $item) {
                if ($item instanceof SplFileInfo && $item->isFile() && $item->getExtension() === 'php') {
                    $pathname = (string)$item->getPathname();
                    $timestamps[$pathname] = $item->getMTime();
                }
            }
        }
        return $timestamps;
    }
}
