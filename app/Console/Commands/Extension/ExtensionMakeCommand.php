<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Console\CommandInterface;
use App\Core\Extension\PluginScaffolder;
use App\View\Theme\ThemeScaffolder;

final class ExtensionMakeCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:make';
    }

    public function getDescription(): string
    {
        return (string)__('cli.extension_make_desc');
    }

    public function execute(array $args): int
    {
        $rawName = '';
        $type = 'plugin';
        $preset = 'minimal';

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if (str_starts_with($arg, '--type=')) {
                $val = strtolower(substr($arg, 7));
                if (in_array($val, ['plugin', 'theme', 'module'], true)) {
                    $type = $val;
                }
                continue;
            }
            if (str_starts_with($arg, '--preset=')) {
                $val = strtolower(substr($arg, 9));
                if (in_array($val, ['minimal', 'web', 'full'], true)) {
                    $preset = $val;
                }
                continue;
            }
            if ($rawName === '' && !str_starts_with($arg, '-')) {
                $rawName = $arg;
            }
        }

        if ($rawName === '') {
            echo __('cli.extension_make_name_required') . PHP_EOL;
            return 1;
        }

        $separatedName = (string)preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $rawName);
        $nameParts = preg_split('/[^a-zA-Z0-9]+/', $separatedName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($nameParts === []) {
            echo __('cli.extension_make_invalid_name') . PHP_EOL;
            return 1;
        }

        $normalizedParts = array_map(static fn (string $part): string => ucfirst(strtolower($part)), $nameParts);
        $studlyName = implode('', $normalizedParts);
        $snakeId = strtolower(implode('_', $nameParts));
        $humanName = implode(' ', $normalizedParts);

        if ($type === 'theme') {
            try {
                $baseDir = (new ThemeScaffolder())->scaffold($snakeId, $humanName);
            } catch (\Throwable $exception) {
                echo __('theme.v5.scaffold_failed', ['message' => $exception->getMessage()]) . PHP_EOL;
                return 1;
            }
            echo __('theme.v5.scaffold_success', ['theme' => $snakeId, 'path' => $baseDir]) . PHP_EOL;
            return 0;
        }

        try {
            $baseDir = (new PluginScaffolder())->scaffold($snakeId, $studlyName, $humanName, $preset, $type);
        } catch (\Throwable $exception) {
            echo $exception->getMessage() . PHP_EOL;
            return 1;
        }

        echo __('cli.extension_make_success', ['id' => $snakeId, 'path' => $baseDir]) . PHP_EOL;
        return 0;
    }
}
