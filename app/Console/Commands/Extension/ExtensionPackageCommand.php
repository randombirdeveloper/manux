<?php

declare(strict_types=1);

namespace App\Console\Commands\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Console\CommandInterface;
use Framework\Engine\ManifestDiscoveryService;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

final class ExtensionPackageCommand implements CommandInterface
{
    public function getName(): string
    {
        return 'extension:package';
    }

    public function getDescription(): string
    {
        return 'Package an extension directory into a distributable ZIP archive';
    }

    public function execute(array $args): int
    {
        $targetId = null;
        $outPath = null;

        foreach ($args as $arg) {
            $arg = trim((string)$arg);
            if (str_starts_with($arg, '--out=')) {
                $outPath = substr($arg, 6);
                continue;
            }
            if ($targetId === null && !str_starts_with($arg, '-')) {
                $targetId = $arg;
            }
        }

        if ($targetId === null) {
            $out = 'Error: Extension ID is required. Usage: php console extension:package <id> [--out=<path>]' . PHP_EOL;
            echo $out;
            return 1;
        }

        $sources = (new ExtensionSourceFactory())->createSources();
        $discovery = new ManifestDiscoveryService($sources);
        $manifests = $discovery->discover();

        $manifest = null;
        foreach ($manifests as $m) {
            if ($m->getId() === $targetId) {
                $manifest = $m;
                break;
            }
        }

        if ($manifest === null) {
            echo sprintf('Error: Extension [%s] not found in catalog.%s', $targetId, PHP_EOL);
            return 1;
        }

        $sourceDir = realpath($manifest->getBasePath());
        if ($sourceDir === false || !is_dir($sourceDir)) {
            echo sprintf('Error: Source directory [%s] not found.%s', $manifest->getBasePath(), PHP_EOL);
            return 1;
        }

        if ($outPath === null) {
            $outDir = \App\Core\Path::storage('packages');
            @mkdir($outDir, 0755, true);
            $outPath = $outDir . '/' . $targetId . '-' . $manifest->getVersion() . '.zip';
        }

        $zip = new ZipArchive();
        if ($zip->open($outPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            echo sprintf('Error: Failed to create ZIP archive at [%s].%s', $outPath, PHP_EOL);
            return 1;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $count = 0;
        foreach ($files as $file) {
            if ($file->isFile()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($sourceDir) + 1);

                if (str_starts_with($relativePath, '.git') || str_contains($relativePath, '/.git') || str_ends_with($relativePath, '.DS_Store')) {
                    continue;
                }

                $zip->addFile($filePath, $relativePath);
                $count++;
            }
        }

        $zip->close();
        echo sprintf('Extension [%s] packaged successfully (%d files): %s%s', $targetId, $count, $outPath, PHP_EOL);
        return 0;
    }
}
