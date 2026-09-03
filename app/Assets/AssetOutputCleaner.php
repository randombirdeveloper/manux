<?php

declare(strict_types=1);

namespace App\Assets;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

final class AssetOutputCleaner
{
    public function __construct(
        private readonly string $publicAssetsRoot,
        private readonly string $quarantineRoot
    ) {
    }

    public function preview(string $manifestPath): array
    {
        $activeFiles = $this->activeFiles($manifestPath);
        $staleFiles = [];

        foreach ($this->distFiles() as $relativePath) {
            if (!isset($activeFiles[$relativePath]) && $this->isAllowedOutput($relativePath)) {
                $staleFiles[] = $relativePath;
            }
        }

        sort($staleFiles);
        return $staleFiles;
    }

    public function quarantine(string $manifestPath): array
    {
        $staleFiles = $this->preview($manifestPath);
        if ($staleFiles === []) {
            return ['run_id' => null, 'files' => []];
        }

        $runId = gmdate('YmdHis') . '-' . bin2hex(random_bytes(6));
        $runRoot = $this->quarantineRoot . '/' . $runId;
        $movedFiles = [];

        foreach ($staleFiles as $relativePath) {
            $source = $this->distRoot() . '/' . $relativePath;
            $destination = $runRoot . '/' . $relativePath;
            $this->createDirectory(dirname($destination));
            if (!rename($source, $destination)) {
                throw new RuntimeException('asset_quarantine_move_failed');
            }
            $movedFiles[] = $relativePath;
        }

        $journal = ['run_id' => $runId, 'files' => $movedFiles];
        file_put_contents(
            $runRoot . '/manifest.json',
            json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL
        );

        return $journal;
    }

    public function restore(string $runId): array
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/', $runId) !== 1) {
            throw new RuntimeException('asset_quarantine_run_id_invalid');
        }

        $runRoot = $this->quarantineRoot . '/' . $runId;
        $journalPath = $runRoot . '/manifest.json';
        $journal = $this->decodeJsonFile($journalPath);
        $files = is_array($journal['files'] ?? null) ? $journal['files'] : [];
        $restored = [];
        $conflicts = [];

        foreach ($files as $relativePath) {
            if (!is_string($relativePath) || !$this->isAllowedOutput($relativePath)) {
                continue;
            }

            $source = $runRoot . '/' . $relativePath;
            $destination = $this->distRoot() . '/' . $relativePath;
            if (!is_file($source)) {
                continue;
            }
            if (file_exists($destination)) {
                $conflicts[] = $relativePath;
                continue;
            }

            $this->createDirectory(dirname($destination));
            if (!rename($source, $destination)) {
                throw new RuntimeException('asset_quarantine_restore_failed');
            }
            $restored[] = $relativePath;
        }

        return ['run_id' => $runId, 'restored' => $restored, 'conflicts' => $conflicts];
    }

    private function activeFiles(string $manifestPath): array
    {
        $manifest = $this->decodeJsonFile($manifestPath);
        $assets = is_array($manifest['assets'] ?? null) ? $manifest['assets'] : [];
        $activeFiles = [];

        foreach ($assets as $entry) {
            $file = is_array($entry) ? ($entry['file'] ?? null) : null;
            if (!is_string($file) || !str_starts_with($file, 'dist/')) {
                continue;
            }

            $relativePath = substr($file, 5);
            if ($this->isAllowedOutput($relativePath)) {
                $activeFiles[$relativePath] = true;
            }
        }

        return $activeFiles;
    }

    private function distFiles(): array
    {
        $distRoot = $this->distRoot();
        if (!is_dir($distRoot)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($distRoot, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($distRoot) + 1));
            }
        }

        return $files;
    }

    private function isAllowedOutput(string $relativePath): bool
    {
        return preg_match(
            '~^(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.[a-f0-9]{12}\.(?:css|js)$~',
            $relativePath
        ) === 1;
    }

    private function decodeJsonFile(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('asset_manifest_missing');
        }

        $decoded = json_decode((string)file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new RuntimeException('asset_manifest_invalid');
        }

        return $decoded;
    }

    private function createDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('asset_directory_create_failed');
        }
    }

    private function distRoot(): string
    {
        return rtrim($this->publicAssetsRoot, '/') . '/dist';
    }
}
