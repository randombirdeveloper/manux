<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sourceRoot = $root . '/resources/assets';
$publicRoot = $root . '/public/assets';
$distRoot = $publicRoot . '/dist';

if (!is_dir($distRoot)) {
    mkdir($distRoot, 0775, true);
}

$assets = [];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($sourceRoot, FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }

    $sourcePath = $file->getPathname();
    $relative = str_replace('\\', '/', substr($sourcePath, strlen($sourceRoot) + 1));
    if (str_ends_with($relative, '-input.css')) {
        continue;
    }
    $contents = (string)file_get_contents($sourcePath);
    if (strtolower($file->getExtension()) === 'css') {
        $contents = (string)preg_replace('/\/\*[\s\S]*?\*\//', '', $contents);
    }
    $contentHash = hash('sha256', $contents);
    $extension = pathinfo($relative, PATHINFO_EXTENSION);
    $base = substr($relative, 0, -strlen($extension) - 1);
    $distRelative = 'dist/' . $base . '.' . substr($contentHash, 0, 12) . '.' . $extension;
    $targetPath = $publicRoot . '/' . $distRelative;
    $targetDirectory = dirname($targetPath);

    if (!is_dir($targetDirectory)) {
        mkdir($targetDirectory, 0775, true);
    }

    file_put_contents($targetPath, $contents);
    $assets[$relative] = [
        'file' => $distRelative,
        'integrity' => 'sha384-' . base64_encode(hash('sha384', $contents, true)),
        'sha256' => $contentHash,
        'bytes' => strlen($contents),
    ];
}

ksort($assets);
$manifest = [
    'version' => 1,
    'assets' => $assets,
];
file_put_contents($publicRoot . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);

$isDryRun = in_array('--dry-run', $argv ?? [], true);
$activeFiles = array_column($assets, 'file');
$distIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($distRoot, FilesystemIterator::SKIP_DOTS));

foreach ($distIterator as $distFile) {
    if (!$distFile->isFile()) {
        continue;
    }

    $ext = strtolower($distFile->getExtension());
    if ($ext !== 'css' && $ext !== 'js') {
        continue;
    }

    $fullPath = str_replace('\\', '/', $distFile->getPathname());
    $distRelPath = str_replace('\\', '/', substr($fullPath, strlen($publicRoot) + 1));

    if (!in_array($distRelPath, $activeFiles, true)) {
        if ($isDryRun) {
            echo '[DRY-RUN] Would purge obsolete asset: ' . $distRelPath . PHP_EOL;
        } else {
            unlink($fullPath);
            echo '[PURGED] Obsolete asset: ' . $distRelPath . PHP_EOL;
        }
    }
}

