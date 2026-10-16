<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Core\Path;

final class ReleaseVersionCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'release:version';
    }

    public function getDescription(): string
    {
        return __('cli.release_version_desc');
    }

    public function execute(array $args): int
    {
        $newVersion = $args[0] ?? null;
        if ($newVersion === null || preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(-[a-zA-Z0-9.]+)?$/', $newVersion) !== 1) {
            echo __('cli.error_line', ['message' => __('cli.release_version_usage')]) . PHP_EOL;
            return 1;
        }

        $channel = 'stable';
        foreach ($args as $arg) {
            if (str_starts_with($arg, '--channel=')) {
                $channel = substr($arg, 10);
            }
        }

        $manifestPath = Path::base('release/manifest.json');
        if (!file_exists($manifestPath)) {
            echo __('cli.error_line', ['message' => __('cli.release_missing_manifest')]) . PHP_EOL;
            return 1;
        }

        $manifest = json_decode((string)file_get_contents($manifestPath), true);
        if (!is_array($manifest)) {
            echo __('cli.error_line', ['message' => __('cli.release_invalid_manifest')]) . PHP_EOL;
            return 1;
        }

        $manifest['version'] = $newVersion;
        $manifest['releaseChannel'] = $channel;

        if (isset($manifest['themes'])) {
            foreach (array_keys($manifest['themes']) as $tName) {
                $manifest['themes'][$tName] = $newVersion;
                $themePath = Path::themes($tName . '/extension.json');
                if (file_exists($themePath)) {
                    $tData = json_decode((string)file_get_contents($themePath), true);
                    if (is_array($tData)) {
                        $tData['version'] = $newVersion;
                        file_put_contents($themePath, json_encode($tData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
                    }
                }
            }
        }

        file_put_contents($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);

        $packageJsonPath = Path::base('package.json');
        if (file_exists($packageJsonPath)) {
            $pkg = json_decode((string)file_get_contents($packageJsonPath), true);
            if (is_array($pkg)) {
                $pkg['version'] = $newVersion;
                file_put_contents($packageJsonPath, json_encode($pkg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL);
            }
        }

        echo __('cli.output_line', ['prefix' => __('cli.status_ok'), 'message' => __('cli.release_version_success', ['version' => $newVersion, 'channel' => $channel])]) . PHP_EOL;
        return 0;
    }
}
