<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sourceRoot = $root . '/resources/assets';
$publicRoot = $root . '/public/assets';
$distRoot = $publicRoot . '/dist';
$isDryRun = in_array('--dry-run', $argv ?? [], true);

if (!$isDryRun && !is_dir($distRoot)) {
    mkdir($distRoot, 0775, true);
}

$assets = [];
if (is_dir($sourceRoot)) {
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
            $contents = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $contents);
        }
        $contentHash = hash('sha256', $contents);
        $extension = pathinfo($relative, PATHINFO_EXTENSION);
        $base = substr($relative, 0, -strlen($extension) - 1);
        $distRelative = 'dist/' . $base . '.' . substr($contentHash, 0, 12) . '.' . $extension;
        $targetPath = $publicRoot . '/' . $distRelative;
        $targetDirectory = dirname($targetPath);

        if (!$isDryRun) {
            if (!is_dir($targetDirectory)) {
                mkdir($targetDirectory, 0775, true);
            }
            file_put_contents($targetPath, $contents);
            $unhashedPath = $publicRoot . '/dist/' . $relative;
            if ($unhashedPath !== $targetPath) {
                file_put_contents($unhashedPath, $contents);
            }
        }

        $assets[$relative] = [
            'file' => $distRelative,
            'integrity' => 'sha384-' . base64_encode(hash('sha384', $contents, true)),
            'sha256' => $contentHash,
            'bytes' => strlen($contents),
        ];
    }
}

ksort($assets);
$manifest = [
    'version' => 1,
    'assets' => $assets,
];

$viteManifestPath = $root . '/public/build/.vite/manifest.json';
if (is_file($viteManifestPath)) {
    $themeManifestPath = $root . '/themes/default/manifest.json';
    $viteManifest = json_decode((string)file_get_contents($viteManifestPath), true, 512, JSON_THROW_ON_ERROR);
    if (is_array($viteManifest)) {
        foreach ($viteManifest as $key => &$entry) {
            if (isset($entry['file'])) {
                $filePath = $root . '/public/build/' . $entry['file'];
                if (is_file($filePath)) {
                    $fileContent = (string)file_get_contents($filePath);
                    $fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                    if ($fileExt === 'js') {
                        $sanitized = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $fileContent);
                        $sanitized = (string)preg_replace('/\\*\\/([gimsuy]*)/', '*(?:)/$1', $sanitized);
                        if ($sanitized !== $fileContent) {
                            $fileContent = $sanitized;
                            if (!$isDryRun) {
                                file_put_contents($filePath, $fileContent);
                            }
                        }
                    } elseif ($fileExt === 'css') {
                        $sanitized = (string)preg_replace('/\\/\\*[\\s\\S]*?\\*\\//', '', $fileContent);
                        if ($sanitized !== $fileContent) {
                            $fileContent = $sanitized;
                            if (!$isDryRun) {
                                file_put_contents($filePath, $fileContent);
                            }
                        }
                    }
                    $entry['integrity'] = 'sha384-' . base64_encode(hash('sha384', $fileContent, true));
                    $entry['sha256'] = hash('sha256', $fileContent);
                    $entry['bytes'] = strlen($fileContent);
                }
            }
        }
        unset($entry);

        $themeRoot = dirname($themeManifestPath);
        $themeAssetsRoot = $themeRoot . '/assets';
        $viteEntriesBySource = [];
        foreach ($viteManifest as $key => $entry) {
            $sourcePath = realpath($themeRoot . '/' . $key);
            if ($sourcePath !== false) {
                $viteEntriesBySource[$sourcePath] = $entry;
            }
        }

        $proxyIterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($themeAssetsRoot, FilesystemIterator::SKIP_DOTS));
        foreach ($proxyIterator as $proxyFile) {
            if (!$proxyFile->isFile() || !in_array(strtolower($proxyFile->getExtension()), ['css', 'js'], true)) {
                continue;
            }

            $proxyContent = (string)file_get_contents($proxyFile->getPathname());
            $proxyExtension = strtolower($proxyFile->getExtension());
            $trimmedProxy = trim($proxyContent);
            $isCssProxy = $proxyExtension === 'css'
                && preg_match('/\A(?:@import\s+(?:url\()?\s*[\'\"][^\'\"]+[\'\"]\s*\)?\s*;\s*)+\z/', $trimmedProxy) === 1;
            $isJsProxy = $proxyExtension === 'js'
                && preg_match('/\A(?:(?:import\s*[\'\"][^\'\"]+[\'\"]|export\s+\*\s+from\s+[\'\"][^\'\"]+[\'\"])\s*;\s*)+\z/', $trimmedProxy) === 1;
            if (!$isCssProxy && !$isJsProxy) {
                continue;
            }

            $imports = [];
            preg_match_all('/(?:@import\s+|(?:import|from)\s*)[\'\"]([^\'\"]+)[\'\"]/', $proxyContent, $imports);
            foreach ($imports[1] ?? [] as $import) {
                $importPath = realpath($proxyFile->getPath() . '/' . $import);
                if ($importPath === false || !isset($viteEntriesBySource[$importPath])) {
                    continue;
                }

                $alias = 'assets/' . str_replace('\\', '/', substr($proxyFile->getPathname(), strlen($themeAssetsRoot) + 1));
                if (isset($viteManifest[$alias])) {
                    break;
                }
                $viteManifest[$alias] = $viteEntriesBySource[$importPath];
                $viteManifest[$alias]['src'] = $alias;
                break;
            }
        }

        if (!$isDryRun) {
            $tmpThemeManifest = $themeManifestPath . '.tmp.' . bin2hex(random_bytes(6));
            file_put_contents($tmpThemeManifest, json_encode($viteManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
            rename($tmpThemeManifest, $themeManifestPath);
        }
    }
}

if (!$isDryRun) {
    $manifestFile = $publicRoot . '/manifest.json';
    $tmpManifest = $manifestFile . '.tmp.' . bin2hex(random_bytes(6));
    file_put_contents($tmpManifest, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL);
    rename($tmpManifest, $manifestFile);
}

$activeFiles = array_merge(
    array_column($assets, 'file'),
    array_map(static fn (string $rel): string => 'dist/' . $rel, array_keys($assets))
);
if (is_dir($distRoot)) {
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
}

$buildAssetsDir = $root . '/public/build/assets';
$quarantineDir = $root . '/storage/quarantine/assets';
if (is_file($viteManifestPath) && is_dir($buildAssetsDir)) {
    $viteManifestData = json_decode((string)file_get_contents($viteManifestPath), true, 512, JSON_THROW_ON_ERROR);
    $activeViteFiles = [];
    if (is_array($viteManifestData)) {
        foreach ($viteManifestData as $entry) {
            if (isset($entry['file'])) {
                $activeViteFiles[] = basename((string)$entry['file']);
            }
            if (isset($entry['css']) && is_array($entry['css'])) {
                foreach ($entry['css'] as $cssFile) {
                    $activeViteFiles[] = basename((string)$cssFile);
                }
            }
            if (isset($entry['assets']) && is_array($entry['assets'])) {
                foreach ($entry['assets'] as $aFile) {
                    $activeViteFiles[] = basename((string)$aFile);
                }
            }
        }
    }

    $scannedQueue = array_values(array_unique($activeViteFiles));
    $scannedIndex = 0;
    while ($scannedIndex < count($scannedQueue)) {
        $currentFile = $scannedQueue[$scannedIndex];
        $scannedIndex++;
        if (!str_ends_with($currentFile, '.js')) {
            continue;
        }
        $candidatePath = $buildAssetsDir . '/' . $currentFile;
        if (!is_file($candidatePath)) {
            continue;
        }
        $jsSource = (string)file_get_contents($candidatePath);
        $chunkMatches = [];
        if (preg_match_all('/(?:from|import)\s*\(?\s*[\'\"]\.\/([^\'\"]+\.js)[\'\"]/', $jsSource, $chunkMatches)) {
            foreach ($chunkMatches[1] as $depChunk) {
                $depBase = basename((string)$depChunk);
                if (!in_array($depBase, $activeViteFiles, true)) {
                    $activeViteFiles[] = $depBase;
                    $scannedQueue[] = $depBase;
                }
            }
        }
    }

    $buildIterator = new DirectoryIterator($buildAssetsDir);
    foreach ($buildIterator as $f) {
        if ($f->isFile()) {
            $fname = $f->getFilename();
            if (!in_array($fname, $activeViteFiles, true)) {
                if ($isDryRun) {
                    echo '[DRY-RUN] Would quarantine obsolete build asset: ' . $fname . PHP_EOL;
                } else {
                    if (!is_dir($quarantineDir)) {
                        mkdir($quarantineDir, 0775, true);
                    }
                    rename($f->getPathname(), $quarantineDir . '/' . $fname);
                    echo '[QUARANTINED] Obsolete build asset: ' . $fname . PHP_EOL;
                }
            }
        }
    }
}
